<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\InventoryMovementType;
use App\Enums\StockCondition;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §22, §37, §57, §58, §102, §142.
 *
 * Port 15 memisahkan diterima-baik dari yang ditolak untuk barang jadi, dan
 * port 25 memberi yang ditolak tempat menyimpan saldonya. Jalur MATERIAL tidak
 * pernah ikut: seluruh yang diterima subcon dianggap BAIK, apa pun keadaannya.
 *
 * Akibatnya material cacat tidak punya cara dinyatakan sama sekali. Hanya ada
 * dua jalan, dan keduanya salah:
 *
 *   - dicatat sebagai diterima  → masuk stok siap pakai, dikeluarkan ke
 *                                 produksi, dan cacatnya baru ketahuan saat
 *                                 barang jadi ditolak (§22);
 *   - dicatat sebagai tidak diterima → §37 menghitungnya sebagai kekurangan
 *                                 kiriman, sehingga IRC tampak masih berutang
 *                                 padahal barangnya sudah ada di gudang subcon.
 *
 * Yang dikunci di berkas ini: keadaan yang sebenarnya dapat dinyatakan —
 * DITERIMA tetapi TIDAK BAIK — dan ledgernya tetap seimbang.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class MaterialAcceptanceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $mainSubconId;
    private int $subconId;
    private int $materialProductId;
    private int $subconStockId;
    private int $ircStockId;
    private int $unitId;
    private ?int $previousMainId = null;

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

    // ------------------------------------------ §58: cacat punya tempatnya

    /**
     * Test terpenting di berkas ini.
     *
     * Kiriman 100, diterima 100, tetapi 15 di antaranya cacat. Yang baik masuk
     * stok siap pakai; yang cacat masuk KARANTINA — ia ada di gudang subcon,
     * jadi harus punya saldo, tetapi bukan pada stok yang boleh dipakai.
     */
    public function testDefectiveMaterialLandsInQuarantineNotInUsableStock(): void
    {
        $this->receive(accepted: '85', rejected: '15');

        $balances = ServiceFactory::inventoryService()->balances($this->subconId, $this->materialProductId);

        $this->assertSame(0, bccomp('85', $balances[StockCondition::GOOD->value], 6));
        $this->assertSame(0, bccomp('15', $balances[StockCondition::QUARANTINE->value], 6));
    }

    /**
     * §22: hanya barang baik yang boleh tampak tersedia. Kalau material cacat
     * ikut terhitung, kekurangannya baru ketahuan saat produksi sudah berjalan.
     */
    public function testDefectiveMaterialIsNotAvailableForProduction(): void
    {
        $this->receive(accepted: '85', rejected: '15');

        $this->assertSame(
            0,
            bccomp('85', ServiceFactory::inventoryAvailabilityService()->onHand($this->subconStockId), 6),
            'Material cacat ikut terhitung sebagai stok siap pakai.',
        );
    }

    /**
     * Ledgernya tetap seimbang: IRC berkurang sebesar yang DITERIMA, dan
     * seluruhnya sampai di subcon — sebagian baik, sebagian karantina.
     *
     * Inilah bentuk yang sama dengan port 25 untuk barang jadi; kalau yang cacat
     * tidak diposting, 15 unit akan ada di gudang tanpa ada di mana pun menurut
     * ledger.
     */
    public function testTheLedgerStaysBalancedAcrossBothWarehouses(): void
    {
        $this->receive(accepted: '85', rejected: '15');

        $row = db_connect()->table('inventory_movements')
            ->selectSum('base_qty', 'total')
            ->where('main_product_id', $this->materialProductId)
            ->get()->getFirstRow('array');

        // 100 saldo awal IRC, -100 keluar, +85 baik, +15 karantina = 100.
        $this->assertSame(
            0,
            bccomp('100', bcadd((string) $row['total'], '0', 6), 6),
            'Ada material yang menguap antara gudang IRC dan gudang subcon.',
        );
    }

    /** §37: yang keluar dari IRC adalah yang diterima — cacat maupun tidak. */
    public function testIrcIsDebitedForEverythingThatWasReceived(): void
    {
        $this->receive(accepted: '85', rejected: '15');

        $this->assertSame(
            0,
            bccomp('0', ServiceFactory::inventoryService()->balance($this->mainSubconId, $this->materialProductId), 6),
            'IRC harus berkurang sebesar seluruh yang diterima, bukan hanya yang baik.',
        );
    }

    /** Tanpa cacat, perilakunya persis seperti sebelum port ini. */
    public function testAFullyGoodReceiptBehavesExactlyAsBefore(): void
    {
        $this->receive(accepted: '100', rejected: '0');

        $balances = ServiceFactory::inventoryService()->balances($this->subconId, $this->materialProductId);

        $this->assertSame(0, bccomp('100', $balances[StockCondition::GOOD->value], 6));
        $this->assertSame(0, bccomp('0', $balances[StockCondition::QUARANTINE->value], 6));
    }

    // ------------------------------------------------------ §102: penjagaan

    /**
     * §102: barang tidak dapat bertambah di dalam pemeriksaan. Dijaga database,
     * bukan hanya oleh controller — invarian yang hanya dijaga kode akan bocor
     * lewat jalur yang belum terjaga.
     */
    public function testAcceptedPlusRejectedCannotExceedReceived(): void
    {
        $detailId = $this->seedDeliveryDetail(delivered: '100', received: '100');

        $this->expectException(\Throwable::class);

        db_connect()->table('delivery_material_details')
            ->where('id', $detailId)
            ->update(['qty_accepted' => '90', 'qty_rejected' => '20']);
    }

    public function testNegativeAcceptanceIsRejectedByTheDatabase(): void
    {
        $detailId = $this->seedDeliveryDetail(delivered: '100', received: '100');

        $this->expectException(\Throwable::class);

        db_connect()->table('delivery_material_details')
            ->where('id', $detailId)
            ->update(['qty_accepted' => '-1', 'qty_rejected' => '0']);
    }

    // ------------------------------------------------------- §142: baris lama

    /**
     * Baris yang sudah ada ditandai seluruhnya diterima baik — bukan NULL.
     *
     * Itu bukan tebakan: sampai port ini tidak ada satu pun jalur yang dapat
     * menyatakan material cacat, sehingga seluruh yang tercatat diterima memang
     * masuk stok siap pakai. Menandainya NULL justru akan berbohong: seolah
     * pemeriksaannya belum dilakukan, padahal stoknya sudah terlanjur bergerak.
     */
    public function testExistingReceiptsAreBackfilledAsFullyAccepted(): void
    {
        $unfilled = db_connect()->table('delivery_material_details')
            ->where('qty_accepted', null)
            ->countAllResults();

        $this->assertSame(0, $unfilled, 'Ada penerimaan lama yang tidak tertandai sama sekali.');
    }

    // ------------------------------------------------------------- bantuan

    /**
     * Tiru konfirmasi penerimaan: IRC berkurang, subcon bertambah menurut
     * keadaannya. Bentuknya sama dengan `DeliveryMaterial::updateStatus()`.
     */
    private function receive(string $accepted, string $rejected): void
    {
        $inventory = ServiceFactory::inventoryService();
        $received  = bcadd($accepted, $rejected, 6);

        $inventory->postForDetail(
            mainProductDetailId: $this->subconStockId,
            type: InventoryMovementType::MATERIAL_RECEIPT,
            baseQty: $accepted,
            documentType: 'delivery_material',
            documentId: 1,
        );

        if (bccomp($rejected, '0', 6) > 0) {
            $inventory->postForDetail(
                mainProductDetailId: $this->subconStockId,
                type: InventoryMovementType::MATERIAL_RECEIPT,
                baseQty: $rejected,
                documentType: 'delivery_material',
                documentId: 1,
                note: 'Diterima fisik namun tidak sesuai standar.',
                condition: StockCondition::QUARANTINE,
            );
        }

        $inventory->postForDetail(
            mainProductDetailId: $this->ircStockId,
            type: InventoryMovementType::MATERIAL_DELIVERY_OUT,
            baseQty: bcmul($received, '-1', 6),
            documentType: 'delivery_material',
            documentId: 1,
        );
    }

    private function seedDeliveryDetail(string $delivered, string $received): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_materials')->insert([
            'code' => 'MATEST-DLV', 'date' => date('Y-m-d'), 'status' => 'pending',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        $db->table('delivery_material_details')->insert([
            'delivery_material_id' => $deliveryId,
            'material_id'          => $this->subconStockId,
            'qty'                  => $delivered,
            'qty_display'          => $delivered,
            'qty_received'         => $received,
            'qty_accepted'         => $received,
            'qty_rejected'         => 0,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        return (int) $db->insertID();
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'MATEST-KG', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        // §3: hanya satu perusahaan utama. Yang ada dipinjam sementara.
        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'MATEST-IRC', 'name' => 'MATEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'MATEST-SC', 'name' => 'MATEST Subcon', 'main' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'MATEST-MAT', 'name' => 'MATEST Material', 'category' => 'Material',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->materialProductId = (int) $db->insertID();

        foreach ([$this->subconId, $this->mainSubconId] as $owner) {
            $db->table('main_product_details')->insert([
                'main_product_id' => $this->materialProductId, 'subcon_id' => $owner, 'quantity' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stockIds[] = (int) $db->insertID();
        }
        [$this->subconStockId, $this->ircStockId] = $stockIds;

        // Saldo awal gudang IRC — yang akan dikirimkan ke subcon.
        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $this->ircStockId,
            type: InventoryMovementType::OPENING_BALANCE,
            baseQty: '100',
        );
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM delivery_material_details WHERE delivery_material_id IN
                        (SELECT id FROM delivery_materials WHERE code LIKE 'MATEST-%')");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'MATEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'MATEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'MATEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'MATEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'MATEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'MATEST-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
