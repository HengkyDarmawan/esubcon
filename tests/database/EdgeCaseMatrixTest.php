<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\InventoryMovementType;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Kasus §101 yang belum tertutup test mana pun.
 *
 * §101 adalah definisi "cukup" menurut spesifikasinya sendiri: dua puluh enam
 * keadaan yang wajib diuji. Setelah dipetakan satu per satu ke suite yang ada,
 * dua puluh dua di antaranya sudah tertutup — sebagian besar oleh test yang
 * ditulis untuk alasan lain, dan itu memang wajar.
 *
 * Empat sisanya tidak. Bukan karena kodenya tidak mendukung — ketiganya justru
 * berjalan hari ini — melainkan karena tidak ada satu pun test yang menyatakan
 * bahwa keadaan itu memang yang diharapkan. Perilaku yang benar tanpa test
 * hanyalah perilaku yang belum sempat berubah.
 *
 * Yang diuji di sini:
 *
 *   Case 4   kiriman datang kurang → kekurangan kembali aktif
 *   Case 8   pilihan produksi TIDAK terikat prioritas perencanaan (§20)
 *   Case 10  satu pengiriman material memuat beberapa transaksi
 *   Case 24  satu pengiriman FG memuat beberapa schedule
 *
 * Peta lengkap kedua puluh enam kasus ada di `docs/audit/BRANCH_COMPARISON.md`.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class EdgeCaseMatrixTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $mainSubconId;
    private int $materialProductId;
    private int $fgProductId;
    private int $materialStockId;
    private int $fgStockId;
    private int $unitId;
    private int $earlyTransactionId;
    private int $lateTransactionId;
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

    // ---------------------------------------------------------------- Case 4

    /**
     * Case 4 — kiriman datang kurang, kekurangan kembali aktif.
     *
     * Ini pasangan Case 3, dan justru yang berbahaya. Selama kiriman masih di
     * jalan, Projected menutup kebutuhannya dan §112 mengizinkan layar
     * menyatakan "cukup setelah kiriman tiba". Tetapi begitu yang datang lebih
     * sedikit, ketenangan itu HARUS hilang lagi.
     *
     * Yang dijaga: `incoming` berhenti dihitung setelah surat jalannya
     * dikonfirmasi (kalau tidak, ia terhitung dua kali — sebagai stok DAN
     * sebagai kiriman), dan kekurangan fisiknya muncul kembali sebesar yang
     * tidak jadi datang.
     */
    public function testAShortArrivalMakesTheShortageActiveAgain(): void
    {
        $availability = ServiceFactory::inventoryAvailabilityService();
        $deliveryId   = $this->pendingMaterialDelivery(qtyBase: '100');

        // Belum ada stok; 100 masih di jalan → cukup, tetapi hanya secara proyeksi.
        $before = $availability->shortage($this->materialStockId, '100');
        $this->assertSame(0, bccomp('100', $before['physical_shortage'], 6));
        $this->assertSame(0, bccomp('0', $before['projected_shortage'], 6), 'Projected menutupinya.');

        // Yang datang hanya 60.
        $this->confirmMaterialDelivery($deliveryId, receivedBase: '60');

        $after = $availability->shortage($this->materialStockId, '100');

        $this->assertSame(
            0,
            bccomp('40', $after['physical_shortage'], 6),
            'Kekurangan fisik harus kembali muncul sebesar yang tidak jadi datang.',
        );
        $this->assertSame(
            0,
            bccomp('40', $after['projected_shortage'], 6),
            'Kiriman yang sudah dikonfirmasi tidak boleh masih terhitung sebagai Incoming.',
        );
    }

    // ---------------------------------------------------------------- Case 8

    /**
     * Case 8 — subcon memilih memproduksi transaksi yang belakangan.
     *
     * §20 menutup pasalnya dengan pembedaan yang tegas:
     *
     *   > Material planning priority does NOT mean Subcontract is forbidden
     *   > from choosing another transaction to produce.
     *
     * Keduanya memang dua hal yang berbeda: prioritas menentukan siapa yang
     * dilayani lebih dulu oleh MATERIAL, sedangkan pilihan produksi ditentukan
     * subcon dari kode schedule yang dikerjakannya. Menyamakan keduanya akan
     * membuat subcon tidak dapat mencatat produksi yang memang ia kerjakan.
     */
    public function testProductionMayBeRecordedAgainstTheLaterScheduleDespitePriority(): void
    {
        $this->reserve($this->earlyTransactionId, '80');
        $this->reserve($this->lateTransactionId, '60');

        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $this->materialStockId,
            type: InventoryMovementType::OPENING_BALANCE,
            baseQty: '100',
        );

        // Perencanaan tetap mendahulukan yang lebih awal.
        $queue = ServiceFactory::inventoryAvailabilityService()->servedByPriority($this->materialStockId);
        $this->assertSame($this->earlyTransactionId, $queue[0]['transaction_id']);

        // Produksi dicatat atas schedule yang BELAKANGAN — dan itu sah.
        $checkupId = $this->recordProduction($this->lateTransactionId, '10');

        $row = db_connect()->table('checkups')->where('id', $checkupId)->get()->getFirstRow('array');

        $this->assertSame(
            $this->lateTransactionId,
            (int) $row['transaction_id'],
            '§20: pilihan produksi tidak terikat urutan prioritas material.',
        );

        // Dan urutan prioritasnya tidak ikut berubah karenanya — keduanya
        // memang menjawab pertanyaan yang berbeda.
        $after = ServiceFactory::inventoryAvailabilityService()->servedByPriority($this->materialStockId);
        $this->assertSame($this->earlyTransactionId, $after[0]['transaction_id']);
    }

    // --------------------------------------------------------------- Case 10

    /**
     * Case 10 — satu pengiriman material memuat beberapa transaksi.
     *
     * `delivery_material_details.transaction_id` ada per BARIS, jadi bentuknya
     * memang mendukung. Yang dijaga di sini: penyaringan per transaksi memang
     * memisahkannya — satu surat jalan tidak boleh membuat kewajiban transaksi
     * lain ikut terbaca sebagai milik transaksi ini.
     */
    public function testOneMaterialShipmentMayServeSeveralTransactions(): void
    {
        $deliveryId = $this->confirmedMaterialDeliveryFor([
            [$this->earlyTransactionId, '40'],
            [$this->lateTransactionId, '25'],
        ]);

        $receipts = ServiceFactory::materialReceiptService();

        $early = $receipts->deliveryVariances($this->earlyTransactionId);
        $late  = $receipts->deliveryVariances($this->lateTransactionId);

        $this->assertCount(1, $early, 'Baris milik transaksi lain ikut terbaca.');
        $this->assertCount(1, $late);
        $this->assertSame(0, bccomp('40', $early[0]['shipped_base'] ?? '0', 6));
        $this->assertSame(0, bccomp('25', $late[0]['shipped_base'] ?? '0', 6));

        // Keduanya memang berasal dari SATU surat jalan yang sama — dan yang
        // dibandingkan NOMORNYA, karena itulah yang dilihat orang (§110).
        $this->assertSame('ECMTEST-DLV-M', $early[0]['delivery_code']);
        $this->assertSame($early[0]['delivery_code'], $late[0]['delivery_code']);
    }

    // --------------------------------------------------------------- Case 24

    /**
     * Case 24 — satu pengiriman FG memuat beberapa schedule.
     *
     * Sama bentuknya dengan Case 10, tetapi akibatnya lebih jauh: pemenuhan
     * schedule dihitung dari penerimaan yang DITERIMA BAIK (§56), sehingga satu
     * surat jalan yang salah dibagi akan menyatakan schedule lain selesai
     * padahal belum.
     */
    public function testOneFgShipmentMayFulfilSeveralSchedules(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->scheduleFg($this->lateTransactionId, '50');

        $this->confirmedFgDeliveryFor([
            [$this->earlyTransactionId, '30', '30'],
            [$this->lateTransactionId, '20', '18'],
        ]);

        $receipts = ServiceFactory::fgReceiptService();

        $early = $receipts->fulfillmentOf($this->earlyTransactionId);
        $late  = $receipts->fulfillmentOf($this->lateTransactionId);

        $this->assertCount(1, $early);
        $this->assertSame(0, bccomp('30', $early[0]['accepted'], 6));
        $this->assertSame(0, bccomp('70', $early[0]['outstanding'], 6));

        $this->assertCount(1, $late);
        // §57: yang ditolak tidak memenuhi schedule — 20 dikirim, 18 diterima
        // baik, jadi sisanya 32 dari target 50.
        $this->assertSame(0, bccomp('18', $late[0]['accepted'], 6));
        $this->assertSame(0, bccomp('32', $late[0]['outstanding'], 6));
    }

    // ------------------------------------------------------------- bantuan

    private function pendingMaterialDelivery(string $qtyBase): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_materials')->insert([
            'code' => 'ECMTEST-DLV-P', 'date' => date('Y-m-d'), 'status' => 'pending',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        $db->table('delivery_material_details')->insert([
            'delivery_material_id' => $deliveryId,
            'material_id'          => $this->materialStockId,
            'transaction_id'       => $this->earlyTransactionId,
            'qty'                  => $qtyBase,
            'qty_display'          => $qtyBase,
            'qty_received'         => 0,
            'qty_base'             => $qtyBase,
            'base_unit_id'         => $this->unitId,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        return $deliveryId;
    }

    /** Terima sebagian: stok bertambah sebesar yang diterima, surat jalan ditutup. */
    private function confirmMaterialDelivery(int $deliveryId, string $receivedBase): void
    {
        $db = db_connect();

        $db->table('delivery_material_details')
            ->where('delivery_material_id', $deliveryId)
            ->update(['qty_received' => $receivedBase, 'qty_accepted' => $receivedBase, 'qty_rejected' => 0]);

        $db->table('delivery_materials')->where('id', $deliveryId)->update(['status' => 'confirm']);

        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $this->materialStockId,
            type: InventoryMovementType::MATERIAL_RECEIPT,
            baseQty: $receivedBase,
            documentType: 'delivery_material',
            documentId: $deliveryId,
        );
    }

    /**
     * @param list<array{0:int,1:string}> $lines transaksi dan qty-nya
     */
    private function confirmedMaterialDeliveryFor(array $lines): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_materials')->insert([
            'code' => 'ECMTEST-DLV-M', 'date' => date('Y-m-d'), 'status' => 'confirm',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        foreach ($lines as [$transactionId, $qty]) {
            $db->table('delivery_material_details')->insert([
                'delivery_material_id' => $deliveryId,
                'material_id'          => $this->materialStockId,
                'transaction_id'       => $transactionId,
                'qty'                  => $qty,
                'qty_display'          => $qty,
                'qty_received'         => $qty,
                'qty_accepted'         => $qty,
                'qty_rejected'         => 0,
                'qty_base'             => $qty,
                'base_unit_id'         => $this->unitId,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
        }

        return $deliveryId;
    }

    /**
     * @param list<array{0:int,1:string,2:string}> $lines transaksi, dikirim, diterima baik
     */
    private function confirmedFgDeliveryFor(array $lines): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_products')->insert([
            'date' => date('Y-m-d'), 'code' => 'ECMTEST-DLV-FG', 'status' => 'confirm',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        foreach ($lines as [$transactionId, $delivered, $accepted]) {
            $db->table('delivery_product_details')->insert([
                'delivery_product_id' => $deliveryId,
                'product_id'          => $this->fgStockId,
                'transaction_id'      => $transactionId,
                'qty'                 => $delivered,
                'qty_received'        => $delivered,
                'qty_accepted'        => $accepted,
                'qty_rejected'        => bcsub($delivered, $accepted, 6),
                'price'               => 0,
                'price_service'       => 0,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }

        return $deliveryId;
    }

    private function scheduleFg(int $transactionId, string $qty): void
    {
        db_connect()->table('transaction_details')->insert([
            'transaction_id' => $transactionId,
            'product_id'     => $this->fgStockId,
            'code'           => 'ECMTEST-DET',
            'qty'            => $qty,
            'description'    => 'ECMTEST',
            'total'          => 0,
            'balance'        => 0,
            'created_by'     => 1,
            'updated_by'     => 1,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    private function reserve(int $transactionId, string $qty): void
    {
        db_connect()->table('stock_reservations')->insert([
            'material_id'    => $this->materialStockId,
            'transaction_id' => $transactionId,
            'qty_reserved'   => $qty,
            'status'         => 'active',
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    private function recordProduction(int $transactionId, string $qty): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('employees')->insert([
            'code' => 'ECMTEST-EMP-' . $transactionId, 'name' => 'ECMTEST Emp', 'position' => 'Operator',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $employeeId = (int) $db->insertID();

        $db->table('machines')->insert([
            'code' => 'ECMTEST-MCH-' . $transactionId, 'name' => 'ECMTEST Machine',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $machineId = (int) $db->insertID();

        $db->table('checkups')->insert([
            'date_fix' => date('Y-m-d'), 'date_use' => date('Y-m-d'),
            'employee_id' => $employeeId, 'machine_id' => $machineId,
            'transaction_id' => $transactionId, 'product_id' => $this->fgStockId,
            'total_production' => $qty, 'total_ok1' => $qty, 'total_ng1' => 0,
            'status' => 1, 'lot_produksi' => 'ECMTEST-LOT-' . $transactionId,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return (int) $db->insertID();
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'ECMTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'ECMTEST-IRC', 'name' => 'ECMTEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'ECMTEST-SC', 'name' => 'ECMTEST Subcon', 'main' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        foreach ([['ECMTEST-MAT', 'Material'], ['ECMTEST-FG', 'FG']] as [$code, $category]) {
            $db->table('main_products')->insert([
                'code' => $code, 'name' => $code, 'category' => $category,
                'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $productIds[] = (int) $db->insertID();

            $db->table('main_product_details')->insert([
                'main_product_id' => end($productIds), 'subcon_id' => $this->subconId, 'quantity' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stockIds[] = (int) $db->insertID();
        }
        [$this->materialProductId, $this->fgProductId] = $productIds;
        [$this->materialStockId, $this->fgStockId]     = $stockIds;

        // §20: yang lebih awal mengantre di depan.
        foreach ([['ECMTEST-TX-A', '-10 days'], ['ECMTEST-TX-B', '-2 days']] as [$code, $offset]) {
            $db->table('transactions')->insert([
                'code' => $code, 'name_sj' => $code, 'subcon_id' => $this->subconId,
                'date' => date('Y-m-d', strtotime($offset)), 'status_sj' => 3,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $txIds[] = (int) $db->insertID();
        }
        [$this->earlyTransactionId, $this->lateTransactionId] = $txIds;
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM delivery_product_details WHERE delivery_product_id IN
                        (SELECT id FROM delivery_products WHERE code LIKE 'ECMTEST-%')");
        $db->query("DELETE FROM delivery_products WHERE code LIKE 'ECMTEST-%'");
        $db->query("DELETE FROM delivery_material_details WHERE delivery_material_id IN
                        (SELECT id FROM delivery_materials WHERE code LIKE 'ECMTEST-%')");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'ECMTEST-%'");
        $db->query("DELETE FROM checkups WHERE lot_produksi LIKE 'ECMTEST-%'");
        $db->query("DELETE FROM machines WHERE code LIKE 'ECMTEST-%'");
        $db->query("DELETE FROM employees WHERE code LIKE 'ECMTEST-%'");
        $db->query("DELETE FROM stock_reservations WHERE transaction_id IN
                        (SELECT id FROM transactions WHERE code LIKE 'ECMTEST-%')");
        $db->query("DELETE FROM transaction_details WHERE transaction_id IN
                        (SELECT id FROM transactions WHERE code LIKE 'ECMTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'ECMTEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'ECMTEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'ECMTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'ECMTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'ECMTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'ECMTEST-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
