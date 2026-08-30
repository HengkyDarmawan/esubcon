<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Services\PricingService;
use App\Services\UnitConversionService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §12, §14, §82, §130, §137 — temuan audit C-01.
 *
 * Sebelum `PricingService` ada, subtotal dihitung `quantity_ordered * unit_price`
 * tanpa mengubah kuantitas ke satuan harga lebih dulu. Test di berkas ini yang
 * mengunci agar kesalahan itu tidak dapat kembali diam-diam.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class PricingServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private PricingService $pricing;

    /** @var array<string,int> */
    private array $unitIds = [];

    private int $subconId;
    private int $coffeeId;
    private int $bubbleWrapId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->pricing = ServiceFactory::pricingService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------ §130: contoh kanonik

    /**
     * Contoh kanonik §130. Inilah bentuk persis dari temuan C-01: tanpa
     * konversi hasilnya Rp10.000.000, seribu kali lipat dari yang benar.
     */
    public function testGramTransactionPricedPerKilogram(): void
    {
        $quote = $this->quoteCoffee(qty: '500', transactionUnit: 'GRAM', unitPrice: '20000', pricingUnit: 'KG');

        $this->assertSame(0, bccomp('0.5', $quote['pricing_qty'], 6), "500 GRAM seharusnya 0,5 KG, hasilnya {$quote['pricing_qty']}");
        $this->assertSame(0, bccomp('10000', $quote['subtotal'], 2), "Subtotal seharusnya Rp10.000, hasilnya Rp{$quote['subtotal']}");
    }

    /**
     * §12 mewajibkan kedua arah bekerja, bukan hanya satuan besar ke kecil.
     */
    public function testKilogramTransactionPricedPerGram(): void
    {
        $quote = $this->quoteCoffee(qty: '2', transactionUnit: 'KG', unitPrice: '20', pricingUnit: 'GRAM');

        $this->assertSame(0, bccomp('2000', $quote['pricing_qty'], 6));
        $this->assertSame(0, bccomp('40000', $quote['subtotal'], 2));
    }

    public function testSameTransactionAndPricingUnitIsUnchanged(): void
    {
        $quote = $this->quoteCoffee(qty: '750', transactionUnit: 'GRAM', unitPrice: '3', pricingUnit: 'GRAM');

        $this->assertSame(0, bccomp('750', $quote['pricing_qty'], 6));
        $this->assertSame(0, bccomp('2250', $quote['subtotal'], 2));
    }

    /**
     * §13: pecahan tidak boleh hilang oleh pembulatan float.
     */
    public function testFractionalQuantityKeepsPrecision(): void
    {
        $quote = $this->quoteCoffee(qty: '333', transactionUnit: 'GRAM', unitPrice: '19999.99', pricingUnit: 'KG');

        $this->assertSame(0, bccomp('0.333', $quote['pricing_qty'], 6));
        // 0,333 x 19.999,99 = 6.659,99667 -> dibulatkan ke 2 desimal.
        $this->assertSame(0, bccomp('6659.99', $quote['subtotal'], 2), "hasilnya Rp{$quote['subtotal']}");
        $this->assertIsString($quote['subtotal'], 'Nilai uang harus berupa string BCMath, bukan float.');
    }

    // -------------------------------------------------- §149: gagal eksplisit

    /**
     * Akar C-01 adalah asumsi diam-diam bahwa satuan harga sama dengan satuan
     * transaksi. Tanpa satuan harga, service harus MENOLAK, bukan menebak.
     */
    public function testMissingPricingUnitIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->pricing->quote(
            itemType: UnitConversionService::ITEM_MATERIAL,
            itemId: $this->coffeeId,
            qty: '500',
            transactionUnitId: $this->unitIds['GRAM'],
            unitPrice: '20000',
            pricingUnitId: null,
        );
    }

    /**
     * §8: KG -> PCS tidak punya arti tanpa aturan khusus item.
     */
    public function testCrossDimensionPricingUnitIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->quoteCoffee(qty: '1', transactionUnit: 'KG', unitPrice: '1000', pricingUnit: 'PCS');
    }

    /**
     * §9: aturan khusus item membuat konversi lintas dimensi menjadi sah —
     * tetapi hanya untuk item yang memilikinya.
     */
    public function testItemSpecificRuleEnablesConversion(): void
    {
        $quote = $this->pricing->quote(
            itemType: UnitConversionService::ITEM_MATERIAL,
            itemId: $this->bubbleWrapId,
            qty: '2',
            transactionUnitId: $this->unitIds['ROLL'],
            unitPrice: '150',
            pricingUnitId: $this->unitIds['METER'],
        );

        $this->assertSame(0, bccomp('200', $quote['pricing_qty'], 6), '2 ROLL seharusnya 200 METER');
        $this->assertSame(0, bccomp('30000', $quote['subtotal'], 2));
    }

    public function testItemSpecificRuleDoesNotLeakToOtherItems(): void
    {
        $this->expectException(BusinessRuleException::class);

        // Kopi tidak punya aturan ROLL -> METER; aturan milik bubble wrap
        // tidak boleh ikut berlaku untuknya.
        $this->pricing->quote(
            itemType: UnitConversionService::ITEM_MATERIAL,
            itemId: $this->coffeeId,
            qty: '2',
            transactionUnitId: $this->unitIds['ROLL'],
            unitPrice: '150',
            pricingUnitId: $this->unitIds['METER'],
        );
    }

    // ------------------------------------------------------ §14: snapshot

    /**
     * Inti §14 dan §67: dokumen final tidak boleh berubah nilainya karena
     * master konversi diperbarui setelah dokumen terbit.
     */
    public function testSnapshotSurvivesMasterConversionChange(): void
    {
        $quote = $this->quoteCoffee(qty: '500', transactionUnit: 'GRAM', unitPrice: '20000', pricingUnit: 'KG');

        $snapshot = [
            'pricing_qty'         => $quote['pricing_qty'],
            'unit_price_snapshot' => $quote['unit_price'],
        ];
        $before = $this->pricing->subtotalFromSnapshot($snapshot);

        // Master diubah: 1 KG kini dicatat 2000 GRAM (tidak masuk akal secara
        // fisik, sengaja ekstrem supaya perubahannya tak mungkin terlewat).
        db_connect()->table('unit_conversions')
            ->where('unit_id', $this->unitIds['KG'])
            ->where('unit_id2', $this->unitIds['GRAM'])
            ->update(['ratio2' => '2000']);

        $after = $this->pricing->subtotalFromSnapshot($snapshot);

        $this->assertSame($before, $after, 'Nilai dari snapshot berubah setelah master diubah.');
        $this->assertSame(0, bccomp('10000', $after, 2));

        // Perhitungan BARU memang harus ikut master yang baru — yang kebal
        // hanyalah dokumen yang sudah bersnapshot.
        $fresh = $this->quoteCoffee(qty: '500', transactionUnit: 'GRAM', unitPrice: '20000', pricingUnit: 'KG');
        $this->assertSame(0, bccomp('5000', $fresh['subtotal'], 2), 'Perhitungan baru seharusnya memakai master terbaru.');
    }

    public function testQuoteCarriesEverythingNeededToReproduceIt(): void
    {
        $quote = $this->quoteCoffee(qty: '500', transactionUnit: 'GRAM', unitPrice: '20000', pricingUnit: 'KG');

        foreach ([
            'pricing_qty', 'pricing_unit_id', 'unit_price', 'subtotal',
            'base_qty', 'base_unit_id', 'conversion_factor_snapshot',
            'transaction_unit_id', 'priced_on',
        ] as $key) {
            $this->assertArrayHasKey($key, $quote, "Snapshot tanpa `{$key}` tidak dapat direproduksi (§14).");
        }

        // Satuan dasar kopi adalah GRAM, jadi base_qty = kuantitas transaksi.
        $this->assertSame($this->unitIds['GRAM'], $quote['base_unit_id']);
        $this->assertSame(0, bccomp('500', $quote['base_qty'], 6));
        $this->assertSame(0, bccomp('0.001', $quote['conversion_factor_snapshot'], 6));
    }

    public function testIncompleteSnapshotIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->pricing->subtotalFromSnapshot(['pricing_qty' => '0.5']);
    }

    public function testToDetailColumnsKeepsLegacyColumnsInSync(): void
    {
        $quote   = $this->quoteCoffee(qty: '500', transactionUnit: 'GRAM', unitPrice: '20000', pricingUnit: 'KG');
        $columns = $this->pricing->toDetailColumns($quote);

        // §146: kolom lama tetap diisi selama masa transisi supaya layar dan
        // PDF yang ada tidak rusak — tetapi nilainya kini yang benar.
        $this->assertSame($quote['subtotal'], $columns['total_price']);
        $this->assertSame($quote['unit_price'], $columns['unit_price']);
        $this->assertSame($quote['unit_price'], $columns['unit_price_snapshot']);
    }

    // -------------------------------------------- §137: komposisi biaya

    /**
     * Padanan rumus lama `(price * berat) / 1000 * 1,05` untuk kasus yang
     * memang diasumsikannya: harga per KG, berat dalam GRAM.
     */
    public function testMaterialCostMatchesLegacyFormulaForGramAndKilogram(): void
    {
        $cost = $this->pricing->composeMaterialCostPerPcs(
            unitPrice: '20000',
            weightPerPcs: '5',
            weightUnitId: $this->unitIds['GRAM'],
            pricingUnitId: $this->unitIds['KG'],
        );

        // (20000 * 5) / 1000 * 1,05 = 105
        $this->assertSame(0, bccomp('105', $cost, 2), "hasilnya {$cost}");
    }

    /**
     * Inilah yang dulu keliru: begitu beratnya BUKAN gram, pembagian 1000 yang
     * di-hardcode membuat biayanya meleset seribu kali (§137).
     */
    public function testMaterialCostDoesNotDivideWhenWeightIsAlreadyInPricingUnit(): void
    {
        $cost = $this->pricing->composeMaterialCostPerPcs(
            unitPrice: '20000',
            weightPerPcs: '5',
            weightUnitId: $this->unitIds['KG'],
            pricingUnitId: $this->unitIds['KG'],
        );

        // 20000 * 5 * 1,05 = 105.000 — bukan 105.
        $this->assertSame(0, bccomp('105000', $cost, 2), "hasilnya {$cost}");
    }

    public function testTotalPricePerPcsSumsComponents(): void
    {
        $total = $this->pricing->composeTotalPricePerPcs('105', ['10.50', '5', null, '0', '4.50']);

        $this->assertSame(0, bccomp('125', $total, 2), "hasilnya {$total}");
    }

    // ------------------------------------------------------------- bantuan

    /** @return array<string, mixed> */
    private function quoteCoffee(string $qty, string $transactionUnit, string $unitPrice, string $pricingUnit): array
    {
        return $this->pricing->quote(
            itemType: UnitConversionService::ITEM_MATERIAL,
            itemId: $this->coffeeId,
            qty: $qty,
            transactionUnitId: $this->unitIds[$transactionUnit],
            unitPrice: $unitPrice,
            pricingUnitId: $this->unitIds[$pricingUnit],
        );
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        // §5, §85: `materials` kini wajib berpemilik, jadi fixture pun harus
        // menyebut pemiliknya — sama seperti data sungguhan.
        $db->table('subcons')->insert([
            'code' => 'PRTEST-SC', 'name' => 'PRTEST Subcon',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $dimensions = [];
        foreach ($db->table('unit_dimensions')->get()->getResultArray() as $row) {
            $dimensions[$row['code']] = (int) $row['id'];
        }

        $units = [
            'GRAM'  => 'WEIGHT',
            'KG'    => 'WEIGHT',
            'METER' => 'LENGTH',
            'PCS'   => 'QUANTITY',
            'ROLL'  => 'QUANTITY',
        ];

        foreach ($units as $name => $dimensionCode) {
            $db->table('units')->insert([
                'name'         => 'PRTEST-' . $name,
                'dimension_id' => $dimensions[$dimensionCode],
                'is_base'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $this->unitIds[$name] = (int) $db->insertID();
        }

        $db->table('unit_conversions')->insert([
            'unit_id'  => $this->unitIds['KG'],
            'unit_id2' => $this->unitIds['GRAM'],
            'ratio'    => '1',
            'ratio2'   => '1000',
        ]);

        $db->table('materials')->insert([
            'subcon_id'  => $this->subconId,
            'code'         => 'PRTEST-COFFEE',
            'name'         => 'Pricing Test Coffee',
            'unit_id'      => $this->unitIds['GRAM'],
            'base_unit_id' => $this->unitIds['GRAM'],
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $this->coffeeId = (int) $db->insertID();

        $db->table('materials')->insert([
            'subcon_id'  => $this->subconId,
            'code'         => 'PRTEST-BUBBLE',
            'name'         => 'Pricing Test Bubble Wrap',
            'unit_id'      => $this->unitIds['METER'],
            'base_unit_id' => $this->unitIds['METER'],
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $this->bubbleWrapId = (int) $db->insertID();

        // §9: 1 ROLL = 100 METER, hanya untuk bubble wrap.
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

        $db->query("DELETE FROM subcons WHERE code LIKE 'PRTEST-%'");

        $db->query("DELETE FROM product_unit_conversions WHERE material_id IN (SELECT id FROM materials WHERE code LIKE 'PRTEST-%')");
        $db->query("DELETE FROM materials WHERE code LIKE 'PRTEST-%'");
        $db->query("DELETE FROM unit_conversions WHERE unit_id IN (SELECT id FROM units WHERE name LIKE 'PRTEST-%') OR unit_id2 IN (SELECT id FROM units WHERE name LIKE 'PRTEST-%')");
        $db->query("DELETE FROM units WHERE name LIKE 'PRTEST-%'");
    }
}
