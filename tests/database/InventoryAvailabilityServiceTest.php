<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Services\InventoryAvailabilityService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §22, §23, §24, §30, §79, §112.
 *
 * §22 melarang mencampur lima konsep yang berbeda. Yang dikunci di sini adalah
 * bahwa kelimanya memang berbeda dan tidak saling menggantikan:
 *
 *     On Hand     stok fisik yang sudah diterima
 *     Reserved    yang sudah dijanjikan ke transaksi lain
 *     Available   On Hand - Reserved
 *     Incoming    sudah dikirim, BELUM diterima  (bukan stok fisik)
 *     Projected   Available + Incoming           (angka perencanaan)
 *
 * Yang paling mudah keliru adalah §79: barang dalam perjalanan menaikkan
 * Projected tetapi TIDAK menaikkan Available, karena belum dapat dipakai
 * produksi. Test §23 di bawah yang menjaganya.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class InventoryAvailabilityServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private InventoryAvailabilityService $availability;

    private int $unitId;
    private int $subconId;
    private int $productId;
    private int $detailId;
    private int $txA;
    private int $txB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->availability = ServiceFactory::inventoryAvailabilityService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------ §22: Available

    public function testAvailableIsOnHandMinusReserved(): void
    {
        $this->setOnHand('1000');
        $this->reserve($this->txA, '300');

        $snapshot = $this->availability->snapshot($this->detailId);

        $this->assertSame(0, bccomp('1000', $snapshot['on_hand'], 6));
        $this->assertSame(0, bccomp('300', $snapshot['reserved'], 6));
        $this->assertSame(0, bccomp('700', $snapshot['available'], 6), "available = {$snapshot['available']}");
    }

    /**
     * §30: reservasi adalah komitmen, bukan penguncian fisik. On Hand tidak
     * berubah — yang berkurang hanya yang boleh dijanjikan lagi.
     */
    public function testReservationDoesNotReducePhysicalStock(): void
    {
        $this->setOnHand('1000');
        $this->reserve($this->txA, '400');

        $this->assertSame(0, bccomp('1000', $this->availability->onHand($this->detailId), 6));
    }

    public function testReservationsAccumulateAcrossTransactions(): void
    {
        $this->setOnHand('1000');
        $this->reserve($this->txA, '300');
        $this->reserve($this->txB, '250');

        $this->assertSame(0, bccomp('550', $this->availability->reserved($this->detailId), 6));
        $this->assertSame(0, bccomp('450', $this->availability->snapshot($this->detailId)['available'], 6));
    }

    /**
     * Saat satu transaksi dihitung ulang, reservasinya sendiri tidak boleh
     * menghalangi dirinya sendiri.
     */
    public function testOwnReservationCanBeExcluded(): void
    {
        $this->setOnHand('1000');
        $this->reserve($this->txA, '300');
        $this->reserve($this->txB, '200');

        $this->assertSame(0, bccomp('200', $this->availability->reserved($this->detailId, $this->txA), 6));
    }

    public function testReleasedReservationsNoLongerCount(): void
    {
        $this->setOnHand('1000');
        $this->reserve($this->txA, '300');
        db_connect()->table('stock_reservations')
            ->where('transaction_id', $this->txA)
            ->update(['status' => 'released', 'released_reason' => 'test']);

        $this->assertSame(0, bccomp('0', $this->availability->reserved($this->detailId), 6));
    }

    // ------------------------------------------------ §24: Incoming

    /**
     * §24: hanya yang benar-benar ada di dalam surat jalan yang sudah terbit.
     */
    public function testIncomingCountsDispatchedButNotYetReceived(): void
    {
        $this->setOnHand('100');
        $this->addDelivery(status: 'pending', qtyBase: '250');

        $snapshot = $this->availability->snapshot($this->detailId);

        $this->assertSame(0, bccomp('250', $snapshot['incoming'], 6));
        $this->assertSame(0, bccomp('100', $snapshot['available'], 6), 'Incoming bukan stok fisik (§24).');
        $this->assertSame(0, bccomp('350', $snapshot['projected_available'], 6));
    }

    /**
     * Yang sudah diterima sudah masuk On Hand; menghitungnya lagi sebagai
     * Incoming berarti menghitung dua kali.
     */
    public function testConfirmedDeliveryIsNotCountedAsIncoming(): void
    {
        $this->setOnHand('350');
        $this->addDelivery(status: 'confirm', qtyBase: '250');

        $this->assertSame(0, bccomp('0', $this->availability->incoming($this->detailId), 6));
    }

    /**
     * §149: satuan kirim yang belum diketahui membuat Incoming tidak dapat
     * dihitung. Menjumlahkan sebagiannya akan terbaca sebagai jumlah penuh.
     */
    public function testUnknownShippedUnitMakesIncomingUncomputable(): void
    {
        $this->setOnHand('100');
        $this->addDelivery(status: 'pending', qtyBase: null);

        $snapshot = $this->availability->snapshot($this->detailId);

        $this->assertNull($snapshot['incoming']);
        $this->assertNull($snapshot['projected_available']);
        $this->assertFalse($snapshot['incoming_is_known']);
        $this->assertSame(0, bccomp('100', $snapshot['available'], 6), 'Available tetap dapat dihitung.');
    }

    // ------------------------------------------------ §23: dua kekurangan

    /**
     * Inti §23: kekurangan fisik dan kekurangan proyeksi berbeda, dan §79
     * melarang menganggap barang dalam perjalanan sudah dapat dipakai.
     */
    public function testPhysicalAndProjectedShortageAreDistinct(): void
    {
        $this->setOnHand('2');
        $this->addDelivery(status: 'pending', qtyBase: '1');

        $shortage = $this->availability->shortage($this->detailId, '5');

        $this->assertSame(0, bccomp('3', $shortage['physical_shortage'], 6), 'kurang 3 sekarang');
        $this->assertSame(0, bccomp('2', $shortage['projected_shortage'], 6), 'kurang 2 setelah kiriman tiba');
    }

    /** §23: kelebihan bukan kekurangan. */
    public function testShortageIsClampedToZero(): void
    {
        $this->setOnHand('10');

        $shortage = $this->availability->shortage($this->detailId, '4');

        $this->assertSame(0, bccomp('0', $shortage['physical_shortage'], 6));
        $this->assertSame(0, bccomp('0', $shortage['projected_shortage'], 6));
    }

    /** Reservasi transaksi lain ikut membuat kekurangan menjadi nyata. */
    public function testReservedStockCountsTowardsShortage(): void
    {
        $this->setOnHand('10');
        $this->reserve($this->txB, '8');

        $shortage = $this->availability->shortage($this->detailId, '5');

        $this->assertSame(0, bccomp('3', $shortage['physical_shortage'], 6));
    }

    public function testProjectedShortageUnknownWhenIncomingUnknown(): void
    {
        $this->setOnHand('2');
        $this->addDelivery(status: 'pending', qtyBase: null);

        $shortage = $this->availability->shortage($this->detailId, '5');

        $this->assertSame(0, bccomp('3', $shortage['physical_shortage'], 6));
        $this->assertNull($shortage['projected_shortage'], 'Yang tidak diketahui tidak boleh dilaporkan sebagai angka.');
    }

    // ------------------------------------------------------------- §112

    public function testOverviewCoversEveryStockRowOfTheSubcon(): void
    {
        $this->setOnHand('10');

        $overview = $this->availability->overviewForSubcon($this->subconId);
        $mine     = array_values(array_filter($overview, fn (array $r): bool => $r['code'] === 'AVTEST-MAT'));

        $this->assertCount(1, $mine);
        foreach (['on_hand', 'reserved', 'available', 'incoming', 'projected_available'] as $key) {
            $this->assertArrayHasKey($key, $mine[0], "§112 menuntut kolom `{$key}` dapat dibedakan.");
        }
    }

    // ------------------------------------------------------------- bantuan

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

    private function addDelivery(string $status, ?string $qtyBase): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_materials')->insert([
            'date'           => date('Y-m-d'),
            'transaction_id' => $this->txA,
            'code'           => 'AVTEST-' . uniqid(),
            'status'         => $status,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        $db->table('delivery_material_details')->insert([
            'delivery_material_id' => $deliveryId,
            'material_id'          => $this->detailId,
            'transaction_id'       => $this->txA,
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

        $db->table('units')->insert(['name' => 'AVTEST-KG', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'AVTEST-SC', 'name' => 'AVTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'AVTEST-MAT', 'name' => 'AVTEST Material', 'category' => 'Material',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $this->productId, 'subcon_id' => $this->subconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->detailId = (int) $db->insertID();

        foreach (['AVTEST-TX-A', 'AVTEST-TX-B'] as $code) {
            $db->table('transactions')->insert([
                'code' => $code, 'name_sj' => 'AVTEST', 'subcon_id' => $this->subconId,
                'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
            ]);
            $txIds[] = (int) $db->insertID();
        }
        [$this->txA, $this->txB] = $txIds;
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM delivery_material_details WHERE delivery_material_id IN (SELECT id FROM delivery_materials WHERE code LIKE 'AVTEST-%')");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'AVTEST-%'");
        $db->query("DELETE FROM stock_reservations WHERE transaction_id IN (SELECT id FROM transactions WHERE code LIKE 'AVTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'AVTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'AVTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'AVTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'AVTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'AVTEST-%'");
    }
}
