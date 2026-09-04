<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Services\UnitConversionService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §12, §14, §82 — temuan audit C-01, sisi penyimpanan.
 *
 * `PricingServiceTest` menguji RUMUSNYA. Berkas ini menguji bahwa rumus itu
 * benar-benar sampai ke baris PO material.
 *
 * Perlu diuji terpisah karena celahnya memang ada di sambungan, bukan di
 * rumusnya: `MaterialOrderDetailRepository::recordLine()` sudah menerima
 * `$pricingUnitId` sejak awal, tetapi `AbstractTransactionService` tidak pernah
 * mengisinya — sehingga seluruh jalur ketat tidak pernah dijalankan sekali pun
 * meski kodenya lengkap.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class MaterialOrderPricingTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    /** @var array<string,int> */
    private array $unitIds = [];

    private int $subconId;
    private int $materialId;
    private int $materialOrderId;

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

    /**
     * Contoh kanonik §130, sampai ke kolomnya: memesan 500 GRAM dengan harga
     * Rp20.000/KG harus tersimpan sebagai Rp10.000 — bukan Rp10.000.000.
     */
    public function testRecordLineStoresConvertedValueAndSnapshot(): void
    {
        $detailId = ServiceFactory::materialOrderDetailRepository()->recordLine(
            materialOrderId: $this->materialOrderId,
            productId: 0,
            materialId: $this->materialId,
            quantityNeeded: 500.0,
            quantityOrdered: 500.0,
            unit: 'MOPTEST-GRAM',
            unitPrice: 20000.0,
            pricingUnitId: $this->unitIds['KG'],
        );

        $row = db_connect()->table('material_order_details')->where('id', $detailId)->get()->getFirstRow('array');

        $this->assertNotNull($row);
        $this->assertSame(0, bccomp('0.5', (string) $row['pricing_qty'], 6), "pricing_qty = {$row['pricing_qty']}");
        $this->assertSame($this->unitIds['KG'], (int) $row['pricing_unit_id']);
        $this->assertSame(0, bccomp('10000', (string) $row['total_price'], 0), "total_price = {$row['total_price']}");

        // §14: cukup untuk menghitung ulang tanpa menyentuh master sama sekali.
        $this->assertSame($this->unitIds['GRAM'], (int) $row['transaction_unit_id']);
        $this->assertSame($this->unitIds['GRAM'], (int) $row['base_unit_id']);
        $this->assertSame(0, bccomp('500', (string) $row['base_qty'], 6));
        $this->assertSame(0, bccomp('0.001', (string) $row['conversion_factor_snapshot'], 6));
        $this->assertNotNull($row['unit_price_snapshot']);
        $this->assertNotNull($row['priced_on']);
    }

    /**
     * §149: selama satuan harga belum diisi, perilaku lama dipertahankan apa
     * adanya — tidak ditebak, dan tidak pula menggagalkan pembuatan PO.
     */
    public function testRecordLineWithoutPricingUnitKeepsLegacyBehaviour(): void
    {
        $detailId = ServiceFactory::materialOrderDetailRepository()->recordLine(
            materialOrderId: $this->materialOrderId,
            productId: 0,
            materialId: $this->materialId,
            quantityNeeded: 500.0,
            quantityOrdered: 500.0,
            unit: 'MOPTEST-GRAM',
            unitPrice: 20000.0,
        );

        $row = db_connect()->table('material_order_details')->where('id', $detailId)->get()->getFirstRow('array');

        $this->assertNull($row['pricing_qty'], 'Tanpa satuan harga, snapshot tidak boleh dikarang.');
        $this->assertSame(0, bccomp('10000000', (string) $row['total_price'], 0), 'Perilaku lama harus utuh, bukan setengah diperbaiki.');
    }

    /**
     * Konversi yang gagal tidak boleh menggagalkan pembuatan PO, dan juga tidak
     * boleh menyimpan snapshot yang mengaku benar.
     */
    public function testUnknownTransactionUnitFallsBackWithoutSnapshot(): void
    {
        $detailId = ServiceFactory::materialOrderDetailRepository()->recordLine(
            materialOrderId: $this->materialOrderId,
            productId: 0,
            materialId: $this->materialId,
            quantityNeeded: 500.0,
            quantityOrdered: 500.0,
            unit: 'MOPTEST-SATUAN-YANG-TIDAK-ADA',
            unitPrice: 20000.0,
            pricingUnitId: $this->unitIds['KG'],
        );

        $row = db_connect()->table('material_order_details')->where('id', $detailId)->get()->getFirstRow('array');

        $this->assertNotNull($row, 'Pembuatan PO tidak boleh gagal karena masalah master data.');
        $this->assertNull($row['pricing_qty']);
    }

    // ------------------------------------------------------------- bantuan

    /**
     * Pricelist tanpa tanggal akhir harus tetap ditemukan.
     *
     * `PricelistRepository::findActiveForMaterial()` dulu menyaring
     * `end_date >= $referenceDate` saja. Perbandingan dengan NULL menghasilkan
     * NULL — bukan true — sehingga setiap kesepakatan "berlaku sampai
     * dibatalkan" tidak pernah ketemu, `unit_price` selalu 0, dan baris PO
     * material terbit tanpa harga.
     *
     * Kegagalannya diam: tidak ada galat, tidak ada baris hilang, hanya angka
     * nol yang terlihat seperti "harganya memang belum diisi". Pada database
     * kerja, 18 dari 18 pricelist material berakhir kosong.
     */
    public function testOpenEndedPricelistIsStillFound(): void
    {
        $db = db_connect();

        $db->table('pricelists')->insert([
            'code'                      => 'MOPTEST-PL',
            'subcon_id'                 => $this->subconId,
            'material_id'               => $this->materialId,
            'price'                     => 0,
            'grand_total_price_per_pcs' => '20000',
            'pricing_unit_id'           => $this->unitIds['KG'],
            'start_date'                => date('Y-m-d', strtotime('-30 days')),
            'end_date'                  => null,
            'created_at'                => date('Y-m-d H:i:s'),
            'updated_at'                => date('Y-m-d H:i:s'),
        ]);

        $found = ServiceFactory::pricelistRepository()
            ->findActiveForMaterial($this->materialId, date('Y-m-d'));

        $this->assertNotNull($found, 'Pricelist tanpa tanggal akhir tidak ditemukan; harga material akan jatuh ke 0.');
        $this->assertSame(0, bccomp('20000', (string) $found['grand_total_price_per_pcs'], 2));
        $this->assertSame($this->unitIds['KG'], (int) $found['pricing_unit_id']);
    }

    /** Yang sudah lewat tanggal akhirnya tetap TIDAK ditemukan. */
    public function testExpiredPricelistIsNotFound(): void
    {
        $db = db_connect();

        $db->table('pricelists')->insert([
            'code'                      => 'MOPTEST-PL',
            'subcon_id'                 => $this->subconId,
            'material_id'               => $this->materialId,
            'price'                     => 0,
            'grand_total_price_per_pcs' => '20000',
            'pricing_unit_id'           => $this->unitIds['KG'],
            'start_date'                => date('Y-m-d', strtotime('-60 days')),
            'end_date'                  => date('Y-m-d', strtotime('-1 day')),
            'created_at'                => date('Y-m-d H:i:s'),
            'updated_at'                => date('Y-m-d H:i:s'),
        ]);

        $this->assertNull(
            ServiceFactory::pricelistRepository()->findActiveForMaterial($this->materialId, date('Y-m-d')),
            'Harga yang sudah berakhir tidak boleh dipakai.',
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
            'code' => 'MOPTEST-SC', 'name' => 'MOPTEST Subcon',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $weightDimensionId = (int) $db->table('unit_dimensions')->where('code', 'WEIGHT')->get()->getFirstRow('array')['id'];

        foreach (['GRAM', 'KG'] as $name) {
            $db->table('units')->insert([
                'name'         => 'MOPTEST-' . $name,
                'dimension_id' => $weightDimensionId,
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
            'code'         => 'MOPTEST-COFFEE',
            'name'         => 'MOP Test Coffee',
            'unit_id'      => $this->unitIds['GRAM'],
            'base_unit_id' => $this->unitIds['GRAM'],
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $this->materialId = (int) $db->insertID();

        $db->table('material_orders')->insert([
            'order_number'      => 'MOPTEST-ORDER',
            'purchase_order_id' => 0,
            'order_date'        => date('Y-m-d'),
            'status'            => 'pending',
            'total_amount'      => 0,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        $this->materialOrderId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM pricelists WHERE code = 'MOPTEST-PL'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'MOPTEST-%'");

        $db->query("DELETE FROM material_order_details WHERE material_order_id IN (SELECT id FROM material_orders WHERE order_number = 'MOPTEST-ORDER')");
        $db->query("DELETE FROM material_orders WHERE order_number = 'MOPTEST-ORDER'");
        $db->query("DELETE FROM materials WHERE code LIKE 'MOPTEST-%'");
        $db->query("DELETE FROM unit_conversions WHERE unit_id IN (SELECT id FROM units WHERE name LIKE 'MOPTEST-%') OR unit_id2 IN (SELECT id FROM units WHERE name LIKE 'MOPTEST-%')");
        $db->query("DELETE FROM units WHERE name LIKE 'MOPTEST-%'");
    }
}
