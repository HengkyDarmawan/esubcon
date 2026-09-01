<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §22–§25, §79, §112, §116.
 *
 * §112 memberi satu larangan yang sangat spesifik:
 *
 *   > Jangan beri tahu pengguna "STOK CUKUP" bila yang membuatnya cukup hanya
 *   > barang yang masih dalam perjalanan.
 *
 * Larangan itu tidak dapat dijaga oleh test service saja, karena yang dilanggar
 * adalah apa yang MUNCUL DI LAYAR. Test di berkas ini merender panelnya
 * sungguhan dan memeriksa teks yang keluar.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class MaterialPlanningViewTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $unitId;
    private int $subconId;
    private int $productId;
    private int $detailId;
    private int $transactionId;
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

    // -------------------------------------------------- baris perencanaan

    public function testPlanningRowCarriesEverySeparateNumber(): void
    {
        $this->addOrderLine(needed: '500');
        $this->setOnHand('200');

        $row = $this->planning()[0];

        foreach ([
            'requirement', 'on_hand', 'reserved', 'available',
            'incoming', 'projected_available', 'physical_shortage', 'projected_shortage',
        ] as $key) {
            $this->assertArrayHasKey($key, $row, "§112 menuntut `{$key}` dapat dibedakan.");
        }

        $this->assertSame(0, bccomp('500', $row['requirement'], 6));
        $this->assertSame(0, bccomp('300', $row['physical_shortage'], 6));
    }

    /**
     * Reservasi transaksi ini sendiri bukan penghalang bagi dirinya sendiri —
     * yang ingin diketahui adalah "berapa yang tersisa untuk saya".
     */
    public function testOwnReservationDoesNotReduceItsOwnAvailability(): void
    {
        $this->addOrderLine(needed: '500');
        $this->setOnHand('500');
        $this->reserve($this->transactionId, '500');

        $row = $this->planning()[0];

        $this->assertSame(0, bccomp('500', $row['available'], 6));
        $this->assertSame('CUKUP', $row['status']);
    }

    // ------------------------------------------------------ §112: statusnya

    public function testStatusIsEnoughWhenPhysicalStockCovers(): void
    {
        $this->addOrderLine(needed: '100');
        $this->setOnHand('100');

        $this->assertSame('CUKUP', $this->planning()[0]['status']);
    }

    /**
     * Inti §112 dan §79: kiriman yang menutup kekurangan TIDAK boleh dinyatakan
     * "cukup" begitu saja — barangnya belum dapat dipakai produksi.
     */
    public function testStatusDistinguishesEnoughOnlyAfterIncomingArrives(): void
    {
        $this->addOrderLine(needed: '100');
        $this->setOnHand('40');
        $this->addPendingDelivery('60');

        $row = $this->planning()[0];

        $this->assertSame('CUKUP_SETELAH_KIRIMAN', $row['status']);
        $this->assertSame(0, bccomp('60', $row['physical_shortage'], 6), 'Kekurangan fisiknya tetap 60.');
        $this->assertSame(0, bccomp('0', $row['projected_shortage'], 6));
    }

    public function testStatusIsShortWhenEvenIncomingCannotCover(): void
    {
        $this->addOrderLine(needed: '100');
        $this->setOnHand('40');
        $this->addPendingDelivery('10');

        $this->assertSame('KURANG', $this->planning()[0]['status']);
    }

    public function testStatusIsUnknownWhenIncomingCannotBeComputed(): void
    {
        $this->addOrderLine(needed: '100');
        $this->setOnHand('40');
        $this->addPendingDelivery(null);

        $this->assertSame('BELUM_DAPAT_DIPASTIKAN', $this->planning()[0]['status']);
    }

    // --------------------------------------------------- yang muncul di layar

    /**
     * §112: kalimat "cukup" tidak boleh muncul begitu saja ketika yang membuatnya
     * cukup hanya barang dalam perjalanan.
     */
    public function testRenderedPanelDoesNotClaimPlainlyEnoughWhileGoodsAreInTransit(): void
    {
        $this->addOrderLine(needed: '100');
        $this->setOnHand('40');
        $this->addPendingDelivery('60');

        $html = $this->renderPanel();

        $this->assertStringContainsString('Cukup setelah kiriman tiba', $html);
        $this->assertStringNotContainsString('>Cukup</span>', $html, 'Layar tidak boleh menyatakan "Cukup" tanpa syarat.');
    }

    public function testRenderedPanelShowsEverySeparateColumn(): void
    {
        $this->addOrderLine(needed: '100');
        $this->setOnHand('100');

        $html = $this->renderPanel();

        foreach (['Kebutuhan', 'On Hand', 'Reserved', 'Available', 'Incoming', 'Projected'] as $label) {
            $this->assertStringContainsString($label, $html, "Kolom `{$label}` harus terlihat (§112).");
        }
    }

    /**
     * §149: yang belum dapat dihitung ditampilkan sebagai tanda tanya, bukan nol.
     */
    public function testRenderedPanelShowsQuestionMarkForUncomputableNumbers(): void
    {
        $this->addOrderLine(needed: '100');
        $this->setOnHand('40');
        $this->addPendingDelivery(null);

        $html = $this->renderPanel();

        $this->assertStringContainsString('Belum dapat dihitung', $html);
        $this->assertStringContainsString('Belum dapat dipastikan', $html);
    }

    public function testRenderedPanelIsEmptyWhenThereIsNothingToPlan(): void
    {
        $html = $this->renderPanel();

        $this->assertStringNotContainsString('Perencanaan Material', $html);
    }

    // ------------------------------------------------------------- bantuan

    /** @return list<array<string, mixed>> */
    private function planning(): array
    {
        return ServiceFactory::inventoryAvailabilityService()->planningForTransaction($this->transactionId);
    }

    private function renderPanel(): string
    {
        return view('transactions/_material_planning', [
            'planning'    => $this->planning(),
            'variances'   => ServiceFactory::materialReceiptService()->deliveryVariances($this->transactionId),
            'outstanding' => ServiceFactory::materialReceiptService()->outstandingByOrderLine($this->transactionId),
        ]);
    }

    private function setOnHand(string $qty): void
    {
        db_connect()->table('main_product_details')->where('id', $this->detailId)->update(['quantity' => $qty]);
    }

    private function reserve(int $transactionId, string $qty): void
    {
        db_connect()->table('stock_reservations')->insert([
            'material_id'    => $this->detailId,
            'transaction_id' => $transactionId,
            'qty_reserved'   => $qty,
            'status'         => 'active',
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    private function addOrderLine(string $needed): void
    {
        db_connect()->table('material_order_details')->insert([
            'material_order_id'  => $this->materialOrderId,
            'material_id'        => $this->detailId,
            'quantity_needed'    => $needed,
            'quantity_ordered'   => $needed,
            'quantity_received'  => 0,
            'unit_price'         => 0,
            'total_price'        => 0,
            'unit1'              => 'PLTEST-KG',
            'status'             => 'pending',
            'is_manual'          => false,
            'is_others_material' => false,
        ]);
    }

    private function addPendingDelivery(?string $qtyBase): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_materials')->insert([
            'date'           => date('Y-m-d'),
            'transaction_id' => $this->transactionId,
            'code'           => 'PLTEST-' . uniqid(),
            'status'         => 'pending',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        $db->table('delivery_material_details')->insert([
            'delivery_material_id' => $deliveryId,
            'material_id'          => $this->detailId,
            'transaction_id'       => $this->transactionId,
            'qty'                  => $qtyBase ?? '1',
            'qty_received'         => 0,
            'qty_base'             => $qtyBase,
            'base_unit_id'         => $qtyBase === null ? null : $this->unitId,
            'price'                => 0,
            'price_service'        => 0,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'PLTEST-KG', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'PLTEST-SC', 'name' => 'PLTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'PLTEST-MAT', 'name' => 'PLTEST Material', 'category' => 'Material',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $this->productId, 'subcon_id' => $this->subconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->detailId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'PLTEST-TX', 'name_sj' => 'PLTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        $db->table('material_orders')->insert([
            'order_number' => 'PLTEST-MO', 'purchase_order_id' => $this->transactionId,
            'order_date' => date('Y-m-d'), 'status' => 'pending', 'total_amount' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->materialOrderId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM delivery_material_details WHERE delivery_material_id IN (SELECT id FROM delivery_materials WHERE code LIKE 'PLTEST-%')");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'PLTEST-%'");
        $db->query("DELETE FROM material_order_details WHERE material_order_id IN (SELECT id FROM material_orders WHERE order_number LIKE 'PLTEST-%')");
        $db->query("DELETE FROM material_orders WHERE order_number LIKE 'PLTEST-%'");
        $db->query("DELETE FROM stock_reservations WHERE transaction_id IN (SELECT id FROM transactions WHERE code LIKE 'PLTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'PLTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'PLTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'PLTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'PLTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'PLTEST-%'");
    }
}
