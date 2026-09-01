<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §40, §41, §62, §72 — port 38.
 *
 * Nomor lot produksi dulu dibuat `MAX + 1` di controller: dibaca, dinaikkan,
 * lalu ditulis — tanpa kunci baris dan tanpa unique constraint. Dua penyimpanan
 * pada hari yang sama menghasilkan lot yang sama.
 *
 * Lot bukan sekadar nomor. §40 menjadikannya penanda telusur produksi, jadi dua
 * produksi yang berbagi satu lot berarti jejaknya **tidak lagi dapat
 * dipisahkan** — dan itu pola yang persis dihapus `DocumentCodeService` pada
 * port 1, hanya saja jalur checkup tidak pernah ikut dipindahkan.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class ProductionLotTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    protected function tearDown(): void
    {
        db_connect()->query(
            "DELETE FROM document_counters WHERE doc_type IN ('lot_produksi', 'lot_compound')"
        );
        parent::tearDown();
    }

    public function testTwoLotsOnTheSameDayAreNeverIdentical(): void
    {
        $codes = ServiceFactory::documentCodeService();

        $first  = $codes->next('lot_produksi', '2026-08-30');
        $second = $codes->next('lot_produksi', '2026-08-30');

        $this->assertNotSame($first, $second, 'Dua produksi berbagi satu lot — jejaknya tidak dapat dipisahkan (§40).');
    }

    /**
     * Bentuk nomornya TIDAK berubah.
     *
     * §62 membolehkan penamaan yang sudah mapan dipertahankan; yang berubah
     * hanya cara nomornya dihasilkan. Kalau bentuknya ikut berubah, lot lama
     * dan lot baru tidak lagi dapat dibandingkan.
     */
    public function testTheLotKeepsItsEstablishedShape(): void
    {
        $lot = ServiceFactory::documentCodeService()->next('lot_produksi', '2026-08-30');

        $this->assertMatchesRegularExpression('/^\d{8}\d{3}$/', $lot);
        $this->assertStringStartsWith('20260830', $lot);
    }

    /** Penghitungnya direset setiap hari, seperti perilaku lama. */
    public function testTheCounterRestartsEachDay(): void
    {
        $codes = ServiceFactory::documentCodeService();

        $codes->next('lot_produksi', '2026-08-30');
        $nextDay = $codes->next('lot_produksi', '2026-08-31');

        $this->assertSame('20260831001', $nextDay);
    }

    /**
     * Lot produksi dan lot compound menghitung hari yang BERBEDA — yang satu
     * `date_fix`, yang lain `date_use` — jadi penghitungnya terpisah.
     */
    public function testProductionAndCompoundLotsCountSeparately(): void
    {
        $codes = ServiceFactory::documentCodeService();

        $codes->next('lot_produksi', '2026-08-30');
        $codes->next('lot_produksi', '2026-08-30');
        $compound = $codes->next('lot_compound', '2026-08-30');

        $this->assertSame('20260830001', $compound, 'Kedua lot berbagi satu penghitung.');
    }

    /**
     * §41: identitas pemeriksa tidak lagi datang dari isian peramban.
     *
     * Sebelumnya `confirm1_by` dan `confirm1_at` diambil dari POST — siapa pun
     * dapat menandatangani pemeriksaan atas nama orang lain, dan menuliskan
     * waktunya sendiri.
     */
    public function testTheCheckerIdentityIsNoLongerTakenFromTheRequest(): void
    {
        $src = (string) file_get_contents(APPPATH . 'Controllers/Checkup.php');

        $this->assertStringNotContainsString(
            "'confirm1_by' => \$this->request->getPost('confirm1_by')",
            $src,
            'Identitas pemeriksa kembali diambil dari POST — peniruan yang §41 larang.',
        );
        $this->assertStringNotContainsString(
            "\$this->request->getPost('confirm1_at')",
            $src,
            'Waktu pemeriksaan kembali diambil dari POST (§41).',
        );
        $this->assertStringContainsString(
            "'confirm1_by' => (int) (session()->get('user_id') ?? 0) ?: null",
            $src,
        );
    }
}
