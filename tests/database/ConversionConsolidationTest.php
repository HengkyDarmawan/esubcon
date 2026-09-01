<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §7, §62, §72, §137, §149 — port 38.
 *
 * §7 meminta konversi satuan dikerjakan SATU engine, dan §137 meminta
 * salinannya dihapus. `UnitConversionService` sudah ada sejak port 4 — tetapi
 * enam salinan rumus rasio yang sama tetap hidup di controller dan model, dan
 * **dua di antaranya gagal diam-diam**: ketika aturan konversinya tidak
 * ditemukan, keduanya mengembalikan kuantitas apa adanya seolah sudah
 * dikonversi.
 *
 * Yang dikunci di sini adalah dua hal:
 *
 *   - konversi lewat id memberi hasil yang sama dengan lewat nama, sehingga
 *     memindahkan pemanggil lama ke engine tidak mengubah angkanya;
 *   - aturan yang hilang **melempar**, bukan mengembalikan angka mentah.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class ConversionConsolidationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $kg;
    private int $gram;
    private int $pcs;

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

    private function service(): \App\Services\UnitConversionService
    {
        return ServiceFactory::unitConversionService();
    }

    // ------------------------------------------------------ hasilnya sama

    public function testConvertingByIdMatchesConvertingByName(): void
    {
        $byId   = $this->service()->convertByUnitIds(2.5, $this->kg, $this->gram);
        $byName = $this->service()->convertByUnitNames(2.5, 'CVTEST-KG', 'CVTEST-GRAM');

        $this->assertSame(2500.0, $byId);
        $this->assertSame($byName, $byId, 'Jalur id dan jalur nama tidak sepakat.');
    }

    /** Arah baliknya memakai baris yang sama, dibaca terbalik. */
    public function testTheReverseDirectionUsesTheSameRow(): void
    {
        $this->assertSame(2.5, $this->service()->convertByUnitIds(2500.0, $this->gram, $this->kg));
    }

    public function testSameUnitIsIdentity(): void
    {
        $this->assertSame(7.0, $this->service()->convertByUnitIds(7.0, $this->kg, $this->kg));
    }

    // -------------------------------------------- yang dulu gagal diam-diam

    /**
     * Inti port 38.
     *
     * Dua salinan lama mengembalikan `$qty` apa adanya di sini. Pada
     * `Checkup::bomQtyToStockUnit()` angka itu masuk ke MUTASI STOK — ledger
     * bergerak sejauh angka yang salah, tanpa satu pun tanda.
     */
    public function testAMissingRuleThrowsInsteadOfReturningTheRawQuantity(): void
    {
        $this->expectException(BusinessRuleException::class);

        // KG dan PCS tidak punya baris konversi: berat tidak dapat menjadi
        // cacahan tanpa aturan khusus produk (§8).
        $this->service()->convertByUnitIds(3.0, $this->kg, $this->pcs);
    }

    /** Pesannya menyebutkan apa yang perlu dilengkapi, bukan sekadar gagal (§107). */
    public function testTheFailureSaysWhatIsMissing(): void
    {
        try {
            $this->service()->convertByUnitIds(3.0, $this->kg, $this->pcs);
            $this->fail('Konversi tanpa aturan seharusnya gagal.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('konversi', strtolower($e->getMessage()));
            $this->assertStringContainsString('Lengkapi', $e->getMessage());
        }
    }

    // ------------------------------------------------- salinannya memang hilang

    /**
     * Rumus rasio tidak lagi ditulis ulang di luar engine-nya.
     *
     * Yang dijaga bukan satu fungsi melainkan kebiasaan menulisnya: satu
     * salinan baru sudah cukup untuk mengembalikan keadaan yang dibereskan
     * port ini.
     */
    public function testTheRatioFormulaLivesInExactlyOnePlace(): void
    {
        $offenders = [];

        foreach ($this->phpFilesUnder(APPPATH) as $file) {
            $relative = str_replace(str_replace('\\', '/', APPPATH), 'app/', $file);

            // Engine dan repositorinya memang boleh — di sanalah rumusnya.
            if (str_contains($relative, 'Services/UnitConversionService.php')
                || str_contains($relative, 'Repositories/UnitConversionRepository.php')) {
                continue;
            }

            foreach (explode("\n", (string) file_get_contents($file)) as $i => $line) {
                // Bentuk khas rumusnya: mengalikan/membagi dengan ratio2 & ratio.
                if (preg_match("/ratio2'?\]?\s*[\/\*]\s*.*ratio'?\]/", $line)
                    || preg_match("/ratio'?\]?\s*[\/\*]\s*.*ratio2'?\]/", $line)) {
                    $offenders[] = $relative . ':' . ($i + 1);
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "Rumus rasio ditulis ulang di luar UnitConversionService (§7, §137):\n"
            . implode("\n", $offenders),
        );
    }

    /** @return list<string> */
    private function phpFilesUnder(string $dir): array
    {
        $out = [];
        $it  = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));

        foreach ($it as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $out[] = str_replace('\\', '/', $file->getPathname());
            }
        }
        sort($out);

        return $out;
    }

    // ------------------------------------------------------------- fixtures

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach (['KG', 'GRAM', 'PCS'] as $name) {
            $db->table('units')->insert([
                'name' => "CVTEST-{$name}", 'created_at' => $now, 'updated_at' => $now,
            ]);
            $id = (int) $db->insertID();
            $this->{strtolower($name)} = $id;
        }

        // 1 KG setara 1000 GRAM.
        $db->table('unit_conversions')->insert([
            'unit_id'    => $this->kg,
            'unit_id2'   => $this->gram,
            'ratio'      => 1,
            'ratio2'     => 1000,
        ]);
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM unit_conversions WHERE unit_id IN (SELECT id FROM units WHERE name LIKE 'CVTEST-%')
                       OR unit_id2 IN (SELECT id FROM units WHERE name LIKE 'CVTEST-%')");
        $db->query("DELETE FROM units WHERE name LIKE 'CVTEST-%'");
    }
}
