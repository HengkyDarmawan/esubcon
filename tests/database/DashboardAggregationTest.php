<?php

declare(strict_types=1);

namespace Tests\Database;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §86, §122 — port 39.
 *
 * Keempat grafik dashboard dulu disusun di dalam perulangan: satu query per
 * HARI untuk dua grafik pertama, lalu satu set query per SUBCON untuk dua
 * sisanya. Pada bulan 31 hari dengan lima subcon itu sekitar 120 query untuk
 * satu pemuatan halaman — masing-masing memindai tabel penuh, karena
 * `EXTRACT()` tidak dapat memakai indeks.
 *
 * Yang dikunci di sini bukan kecepatannya, melainkan **angkanya**: agregasi
 * satu query harus memberi hasil yang sama persis dengan perulangan yang
 * digantikannya. Optimasi yang mengubah angka bukan optimasi, melainkan bug
 * yang lebih cepat.
 *
 * Perulangan lamanya ditulis ulang di berkas ini sebagai pembanding, sehingga
 * kesetaraannya diperiksa terhadap perilaku yang sungguh-sungguh ada — bukan
 * terhadap ingatan tentang perilaku itu.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class DashboardAggregationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $transactionId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFixtures();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    /** Perulangan lama: satu query per hari. */
    private function legacyDailyChart(int $month, int $year): array
    {
        $db  = db_connect();
        $out = [];

        foreach (range(1, 31) as $day) {
            $row = $db->table('checkups')
                ->select('COUNT(total_production) AS total_sum')
                ->where("EXTRACT(DAY FROM created_at) = {$day}", null, false)
                ->where("EXTRACT(MONTH FROM created_at) = {$month}", null, false)
                ->where("EXTRACT(YEAR FROM created_at) = {$year}", null, false)
                ->get()->getRowArray();

            $out[$day] = (int) ($row['total_sum'] ?? 0);
        }

        return $out;
    }

    /** Agregasi baru: satu query untuk seluruh bulan. */
    private function aggregatedDailyChart(int $month, int $year): array
    {
        $rows = db_connect()->table('checkups')
            ->select('EXTRACT(DAY FROM created_at) AS d, COUNT(total_production) AS total_sum')
            ->where("EXTRACT(MONTH FROM created_at) = {$month}", null, false)
            ->where("EXTRACT(YEAR FROM created_at) = {$year}", null, false)
            ->groupBy('d')
            ->get()->getResultArray();

        $byDay = [];
        foreach ($rows as $row) {
            $byDay[(int) $row['d']] = (int) $row['total_sum'];
        }

        $out = [];
        foreach (range(1, 31) as $day) {
            $out[$day] = $byDay[$day] ?? 0;
        }

        return $out;
    }

    public function testTheAggregatedDailyChartMatchesTheLoopItReplaced(): void
    {
        $month = (int) date('m', strtotime('2026-08-01'));
        $year  = 2026;

        $this->assertSame(
            $this->legacyDailyChart($month, $year),
            $this->aggregatedDailyChart($month, $year),
            'Agregasi memberi angka yang berbeda dari perulangan yang digantikannya.',
        );
    }

    /** Hari tanpa data tetap muncul sebagai nol, bukan hilang dari grafik. */
    public function testDaysWithoutDataStayInTheChartAsZero(): void
    {
        $chart = $this->aggregatedDailyChart(8, 2026);

        $this->assertCount(31, $chart);
        $this->assertSame(0, $chart[27], 'Hari tanpa produksi hilang dari grafik.');
    }

    /** Hari yang ada datanya benar-benar terhitung. */
    public function testDaysWithDataAreCounted(): void
    {
        $chart = $this->aggregatedDailyChart(8, 2026);

        $this->assertSame(2, $chart[3], 'Dua checkup pada 3 Agustus tidak terhitung.');
        $this->assertSame(1, $chart[9]);
    }

    /**
     * Penjumlahan per subcon setara dengan query per subcon yang digantikannya.
     */
    public function testTheSubconSumMatchesThePerSubconQueries(): void
    {
        $db   = db_connect();
        $year = 2026;

        $legacy = (float) ($db->table('checkups')
            ->select('SUM(checkups.total_production) AS total_sum')
            ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
            ->where('transactions.subcon_id', $this->subconId)
            ->where("EXTRACT(YEAR FROM checkups.created_at) = {$year}", null, false)
            ->get()->getRowArray()['total_sum'] ?? 0);

        $rows = $db->table('checkups')
            ->select('transactions.subcon_id AS sid, SUM(checkups.total_production) AS total_sum')
            ->join('transactions', 'transactions.id = checkups.transaction_id', 'left')
            ->where("EXTRACT(YEAR FROM checkups.created_at) = {$year}", null, false)
            ->groupBy('transactions.subcon_id')
            ->get()->getResultArray();

        $aggregated = 0.0;
        foreach ($rows as $row) {
            if ((int) $row['sid'] === $this->subconId) {
                $aggregated = (float) $row['total_sum'];
            }
        }

        $this->assertSame($legacy, $aggregated);
        $this->assertGreaterThan(0.0, $aggregated, 'Fixture tidak menghasilkan produksi apa pun.');
    }

    // ------------------------------------------------------------- fixtures

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('subcons')->insert([
            'code' => 'DASHTEST-SC', 'name' => 'Dash Test', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'DASHTEST-SCH', 'name_sj' => '0', 'date' => '2026-08-01',
            'subcon_id' => $this->subconId, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        // Tiga checkup pada tiga tanggal berbeda: dua pada 3 Agustus, satu pada
        // 9 Agustus — sehingga hari berdata dan hari kosong sama-sama teruji.
        foreach (['2026-08-03 08:00:00', '2026-08-03 13:00:00', '2026-08-09 09:00:00'] as $at) {
            $db->table('checkups')->insert([
                'transaction_id'   => $this->transactionId,
                'employee_id'      => 1,
                'machine_id'       => 1,
                'product_id'       => 1,
                'total_production' => 100,
                'total_ok3'        => 90,
                'status'           => 1,
                'created_at'       => $at,
                'updated_at'       => $at,
            ]);
        }
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM checkups WHERE transaction_id IN
                    (SELECT id FROM transactions WHERE code LIKE 'DASHTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'DASHTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'DASHTEST-%'");
    }
}
