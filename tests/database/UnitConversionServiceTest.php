<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Services\UnitConversionService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §7–§11, §13, §14.
 *
 * Menguji dua jalur `UnitConversionService`:
 *
 *   - jalur lama (`convertByUnitNames`), yang dipakai alur penerimaan stok dan
 *     sebelumnya diam-diam mengembalikan kuantitas tak terkonversi;
 *   - jalur ketat (`convertForItem`), untuk pricing dan ledger.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class UnitConversionServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private UnitConversionService $units;

    /** @var array<string,int> */
    private array $unitIds = [];

    private int $subconId;
    private int $materialId;
    private int $bubbleWrapId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->units = ServiceFactory::unitConversionService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // -------------------------------------------------- jalur ketat: konversi

    public function testKilogramToGram(): void
    {
        $result = $this->units->convertForItem('1', $this->unitIds['KG'], $this->unitIds['GRAM']);

        $this->assertSame(0, bccomp('1000', $result, 6), "1 KG seharusnya 1000 GRAM, hasilnya {$result}");
    }

    public function testGramToKilogram(): void
    {
        $result = $this->units->convertForItem('2500', $this->unitIds['GRAM'], $this->unitIds['KG']);

        $this->assertSame(0, bccomp('2.5', $result, 6), "2500 GRAM seharusnya 2,5 KG, hasilnya {$result}");
    }

    /**
     * §13: kuantitas pecahan harus bertahan. Jalur lama memakai float.
     */
    public function testFractionalQuantitySurvives(): void
    {
        $result = $this->units->convertForItem('0.5', $this->unitIds['KG'], $this->unitIds['GRAM']);

        $this->assertSame(0, bccomp('500', $result, 6));
    }

    public function testSameUnitIsIdentity(): void
    {
        $result = $this->units->convertForItem('7.25', $this->unitIds['KG'], $this->unitIds['KG']);

        $this->assertSame(0, bccomp('7.25', $result, 6));
    }

    /**
     * TON tidak punya aturan langsung ke GRAM; harus dirangkai lewat KG.
     */
    public function testConversionViaChain(): void
    {
        $result = $this->units->convertForItem('1', $this->unitIds['TON'], $this->unitIds['GRAM']);

        $this->assertSame(0, bccomp('1000000', $result, 6), "1 TON seharusnya 1.000.000 GRAM, hasilnya {$result}");
    }

    // ------------------------------------------- jalur ketat: aturan per item

    /**
     * §9 dan §38: 1 ROLL = 100 METER hanya berlaku untuk item tertentu, dan
     * merupakan satu-satunya cara sah melintasi dimensi.
     */
    public function testItemSpecificConversionCrossesDimensions(): void
    {
        $result = $this->units->convertForItem(
            '2',
            $this->unitIds['ROLL'],
            $this->unitIds['METER'],
            UnitConversionService::ITEM_MATERIAL,
            $this->bubbleWrapId,
        );

        $this->assertSame(0, bccomp('200', $result, 6), "2 ROLL seharusnya 200 METER, hasilnya {$result}");
    }

    public function testItemSpecificConversionIsReversible(): void
    {
        $result = $this->units->convertForItem(
            '100',
            $this->unitIds['METER'],
            $this->unitIds['ROLL'],
            UnitConversionService::ITEM_MATERIAL,
            $this->bubbleWrapId,
        );

        $this->assertSame(0, bccomp('1', $result, 6));
    }

    /**
     * Aturan khusus item tidak boleh bocor ke item lain (§9).
     */
    public function testItemSpecificConversionDoesNotLeak(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->units->convertForItem(
            '2',
            $this->unitIds['ROLL'],
            $this->unitIds['METER'],
            UnitConversionService::ITEM_MATERIAL,
            $this->materialId,
        );
    }

    // ------------------------------------------------ jalur ketat: penolakan

    /**
     * §8: konversi lintas dimensi tanpa aturan khusus item harus ditolak.
     */
    public function testCrossDimensionIsRejectedWithoutItemRule(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->units->convertForItem('1', $this->unitIds['KG'], $this->unitIds['PCS']);
    }

    /**
     * Satuan tanpa dimensi tidak dapat diverifikasi, jadi ditolak — bukan
     * ditebak (§149).
     */
    public function testUnitWithoutDimensionIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->units->convertForItem('1', $this->unitIds['TANPA_DIMENSI'], $this->unitIds['GRAM']);
    }

    public function testMissingConversionThrowsInsteadOfReturningZero(): void
    {
        $this->expectException(BusinessRuleException::class);

        // BOX sedimensi dengan PCS tetapi tidak ada aturan penghubungnya.
        $this->units->convertForItem('1', $this->unitIds['BOX'], $this->unitIds['PCS']);
    }

    public function testCanConvertReportsWithoutThrowing(): void
    {
        $this->assertTrue($this->units->canConvertForItem($this->unitIds['KG'], $this->unitIds['GRAM']));
        $this->assertFalse($this->units->canConvertForItem($this->unitIds['KG'], $this->unitIds['PCS']));
        $this->assertFalse($this->units->canConvertForItem($this->unitIds['BOX'], $this->unitIds['PCS']));
        $this->assertTrue($this->units->canConvertForItem(
            $this->unitIds['ROLL'],
            $this->unitIds['METER'],
            UnitConversionService::ITEM_MATERIAL,
            $this->bubbleWrapId,
        ));
    }

    // ------------------------------------------------------------- satuan dasar

    public function testBaseUnitFallsBackToUnitId(): void
    {
        $this->assertSame(
            $this->unitIds['GRAM'],
            $this->units->baseUnitIdFor(UnitConversionService::ITEM_MATERIAL, $this->materialId),
        );
    }

    public function testToBaseForNormalisesToItemBaseUnit(): void
    {
        $result = $this->units->toBaseFor(
            UnitConversionService::ITEM_MATERIAL,
            $this->materialId,
            '2.5',
            $this->unitIds['KG'],
        );

        $this->assertSame(0, bccomp('2500', $result, 6));
    }

    // ------------------------------------------------------------- snapshot §14

    /**
     * §14: dokumen final tidak boleh berubah nilainya ketika master diubah.
     */
    public function testSnapshotIsImmuneToMasterChanges(): void
    {
        $snapshot = $this->units->getFactorSnapshotForItem(
            $this->unitIds['ROLL'],
            $this->unitIds['METER'],
            UnitConversionService::ITEM_MATERIAL,
            $this->bubbleWrapId,
        );

        $this->assertSame(0, bccomp('200', $this->units->convertWithSnapshot('2', $snapshot), 6));

        db_connect()->table('product_unit_conversions')
            ->where('material_id', $this->bubbleWrapId)
            ->update(['factor' => '150.000000']);

        $fresh = ServiceFactory::unitConversionService();
        // Instance baru diperlukan: memo graf konversi bersifat per-instance.
        $freshResult = (new UnitConversionService(
            ServiceFactory::unitRepository(),
            ServiceFactory::unitConversionRepository(),
            service('logger'),
        ))->convertForItem('2', $this->unitIds['ROLL'], $this->unitIds['METER'], UnitConversionService::ITEM_MATERIAL, $this->bubbleWrapId);

        $this->assertSame(0, bccomp('300', $freshResult, 6), 'Transaksi baru memakai aturan terbaru.');
        $this->assertSame(0, bccomp('200', $this->units->convertWithSnapshot('2', $snapshot), 6), 'Dokumen lama TIDAK berubah.');
    }

    public function testSnapshotRecordsItsSource(): void
    {
        $global = $this->units->getFactorSnapshotForItem($this->unitIds['KG'], $this->unitIds['GRAM']);
        $this->assertSame('global', $global['source']);

        $item = $this->units->getFactorSnapshotForItem(
            $this->unitIds['ROLL'],
            $this->unitIds['METER'],
            UnitConversionService::ITEM_MATERIAL,
            $this->bubbleWrapId,
        );
        $this->assertSame('item', $item['source']);
    }

    // ------------------------------------------------------------- jalur lama

    /**
     * Arah konversi jalur lama sempat TERBALIK: rumusnya `ratio/ratio2`
     * sementara semantik datanya `ratio unit_id = ratio2 unit_id2`.
     *
     * Pemanggilnya adalah jalur penerimaan material yang mengubah stok, jadi
     * menerima 1 kg tercatat sebagai 0,001 gram — meleset sejuta kali.
     */
    public function testLegacyConversionDirectionMatchesDataSemantics(): void
    {
        $this->assertEqualsWithDelta(
            1000.0,
            $this->units->convertByUnitNames(1.0, 'UCTEST-KG', 'UCTEST-GRAM'),
            0.000001,
            '1 KG harus menjadi 1000 GRAM.',
        );

        $this->assertEqualsWithDelta(
            2.5,
            $this->units->convertByUnitNames(2500.0, 'UCTEST-GRAM', 'UCTEST-KG'),
            0.000001,
            'Arah baliknya juga harus benar.',
        );
    }

    /**
     * Jalur lama dan jalur ketat harus sepakat — keduanya membaca master yang
     * sama, jadi selisih di antaranya berarti salah satunya keliru.
     */
    public function testLegacyAndStrictPathsAgree(): void
    {
        $legacy = $this->units->convertByUnitNames(2.5, 'UCTEST-KG', 'UCTEST-GRAM');
        $strict = $this->units->convertForItem('2.5', $this->unitIds['KG'], $this->unitIds['GRAM']);

        $this->assertSame(0, bccomp((string) $legacy, $strict, 6), "legacy={$legacy} strict={$strict}");
    }

    /**
     * Bug yang ditutup: sebelumnya method ini mengembalikan kuantitas APA ADANYA
     * ketika nama satuan tidak ditemukan. Pemanggilnya adalah jalur penerimaan
     * material yang mengubah stok, sehingga angka yang tidak terkonversi
     * langsung menjadi stok yang salah.
     */
    public function testLegacyConversionFailsLoudlyOnUnknownUnit(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->units->convertByUnitNames(5.0, 'UCTEST-KG', 'SATUAN-YANG-TIDAK-ADA');
    }

    public function testLegacyConversionStillThrowsWhenRuleMissing(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->units->convertByUnitNames(1.0, 'UCTEST-BOX', 'UCTEST-PCS');
    }

    // ------------------------------------------------- perlindungan tingkat DB

    public function testDatabaseRejectsDuplicateConversionPair(): void
    {
        $this->expectException(\Throwable::class);

        $db = db_connect();
        $db->table('unit_conversions')->insert([
            'unit_id' => $this->unitIds['BOX'], 'unit_id2' => $this->unitIds['PCS'],
            'ratio' => '1', 'ratio2' => '20',
        ]);
        $db->table('unit_conversions')->insert([
            'unit_id' => $this->unitIds['BOX'], 'unit_id2' => $this->unitIds['PCS'],
            'ratio' => '1', 'ratio2' => '50',
        ]);
    }

    public function testDatabaseRejectsZeroRatio(): void
    {
        $this->expectException(\Throwable::class);

        db_connect()->table('unit_conversions')->insert([
            'unit_id' => $this->unitIds['BOX'], 'unit_id2' => $this->unitIds['PCS'],
            'ratio' => '0', 'ratio2' => '20',
        ]);
    }

    public function testDatabaseRejectsItemRuleWithBothIds(): void
    {
        $this->expectException(\Throwable::class);

        db_connect()->table('product_unit_conversions')->insert([
            'product_id'   => 1,
            'material_id'  => $this->materialId,
            'from_unit_id' => $this->unitIds['ROLL'],
            'to_unit_id'   => $this->unitIds['METER'],
            'factor'       => '100',
        ]);
    }

    // ------------------------------------------------------------------ fixtures

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        // §5, §85: `materials` kini wajib berpemilik, jadi fixture pun harus
        // menyebut pemiliknya — sama seperti data sungguhan.
        $db->table('subcons')->insert([
            'code' => 'UCTEST-SC', 'name' => 'UCTEST Subcon',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $dimensions = [];
        foreach ($db->table('unit_dimensions')->get()->getResultArray() as $row) {
            $dimensions[$row['code']] = (int) $row['id'];
        }

        // `is_base` dibiarkan false: satuan dasar per item ditetapkan lewat
        // `materials.base_unit_id`, dan indeks unik "satu base per dimensi"
        // tidak boleh bentrok dengan data yang sudah ada.
        $units = [
            'GRAM'          => 'WEIGHT',
            'KG'            => 'WEIGHT',
            'TON'           => 'WEIGHT',
            'METER'         => 'LENGTH',
            'PCS'           => 'QUANTITY',
            'BOX'           => 'QUANTITY',
            'ROLL'          => 'QUANTITY',
            'TANPA_DIMENSI' => null,
        ];

        foreach ($units as $name => $dimensionCode) {
            $db->table('units')->insert([
                'name'         => 'UCTEST-' . $name,
                'dimension_id' => $dimensionCode === null ? null : $dimensions[$dimensionCode],
                'is_base'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $this->unitIds[$name] = (int) $db->insertID();
        }

        foreach ([['KG', 'GRAM', '1', '1000'], ['TON', 'KG', '1', '1000']] as [$from, $to, $r1, $r2]) {
            $db->table('unit_conversions')->insert([
                'unit_id'  => $this->unitIds[$from],
                'unit_id2' => $this->unitIds[$to],
                'ratio'    => $r1,
                'ratio2'   => $r2,
            ]);
        }

        $db->table('materials')->insert([
            'subcon_id'  => $this->subconId,
            'code'       => 'UCTEST-COFFEE',
            'name'       => 'UC Test Coffee',
            'unit_id'    => $this->unitIds['GRAM'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->materialId = (int) $db->insertID();

        $db->table('materials')->insert([
            'subcon_id'  => $this->subconId,
            'code'         => 'UCTEST-BUBBLE',
            'name'         => 'UC Test Bubble Wrap',
            'unit_id'      => $this->unitIds['METER'],
            'base_unit_id' => $this->unitIds['METER'],
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $this->bubbleWrapId = (int) $db->insertID();

        // §38: 1 ROLL = 100 METER, khusus material ini.
        $db->table('product_unit_conversions')->insert([
            'material_id'  => $this->bubbleWrapId,
            'from_unit_id' => $this->unitIds['ROLL'],
            'to_unit_id'   => $this->unitIds['METER'],
            'factor'       => '100.000000',
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM subcons WHERE code LIKE 'UCTEST-%'");

        $db->query("DELETE FROM product_unit_conversions WHERE material_id IN (SELECT id FROM materials WHERE code LIKE 'UCTEST-%')");
        $db->query("DELETE FROM materials WHERE code LIKE 'UCTEST-%'");
        $db->query("DELETE FROM unit_conversions WHERE unit_id IN (SELECT id FROM units WHERE name LIKE 'UCTEST-%') OR unit_id2 IN (SELECT id FROM units WHERE name LIKE 'UCTEST-%')");
        $db->query("DELETE FROM units WHERE name LIKE 'UCTEST-%'");
    }
}
