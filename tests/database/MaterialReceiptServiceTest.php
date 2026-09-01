<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Services\MaterialReceiptService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §23, §25, §26, §27, §71 — temuan audit C-02.
 *
 * Contoh wajib §25 dan §26 dijadikan test langsung:
 *
 *     dikirim 2 KG, diterima 1 KG  -> selisih 1, sisa kewajiban tetap ada
 *     disetujui 10 KG, diterima 9  -> outstanding 1 KG
 *
 * Yang paling penting justru kasus yang TIDAK dapat dihitung: baris tanpa
 * satuan kirim harus dilaporkan apa adanya, bukan diisi nol — nol akan terbaca
 * sebagai "tidak ada masalah" (§149).
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class MaterialReceiptServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private MaterialReceiptService $receipts;

    private int $kgUnitId;
    private int $gramUnitId;
    private int $subconId;
    private int $transactionId;
    private int $productId;
    private int $detailId;
    private int $materialOrderId;
    private int $deliveryId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->receipts = ServiceFactory::materialReceiptService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------- §25: selisih penerimaan

    /**
     * Contoh kanonik §25: dikirim 2 KG, diterima 1 KG.
     */
    public function testShortReceiptIsRecordedAsVariance(): void
    {
        $this->addDeliveryLine(shipped: '2', received: '1', withUnits: true);

        $variances = $this->myVariances();

        $this->assertCount(1, $variances);
        $this->assertTrue($variances[0]['comparable']);
        $this->assertSame(0, bccomp('1', $variances[0]['variance'], 6), "selisih = {$variances[0]['variance']}");
        $this->assertTrue($variances[0]['is_short'], 'Kekurangan penerimaan harus tertandai.');
    }

    public function testFullReceiptHasNoVariance(): void
    {
        $this->addDeliveryLine(shipped: '2', received: '2', withUnits: true);

        $variances = $this->myVariances();

        $this->assertSame(0, bccomp('0', $variances[0]['variance'], 6));
        $this->assertFalse($variances[0]['is_short']);
    }

    /**
     * §149: baris lama tidak menyatakan satuan kirimnya. Melaporkannya nol akan
     * terbaca sebagai "tidak ada masalah", padahal justru belum diketahui.
     */
    public function testMissingShippedUnitIsReportedAsUncomputableNotZero(): void
    {
        $this->addDeliveryLine(shipped: '2', received: '1', withUnits: false);

        $variances = $this->myVariances();

        $this->assertFalse($variances[0]['comparable']);
        $this->assertNull($variances[0]['variance'], 'Selisih yang tidak diketahui tidak boleh dilaporkan sebagai angka.');
        $this->assertFalse($variances[0]['is_short'], 'Yang belum diketahui juga tidak boleh diklaim aman.');
    }

    /**
     * Surat jalan yang belum dikonfirmasi belum menggerakkan apa pun (§24).
     */
    public function testDraftDeliveryIsNotCounted(): void
    {
        $this->addDeliveryLine(shipped: '2', received: '1', withUnits: true);
        db_connect()->table('delivery_materials')->where('id', $this->deliveryId)->update(['status' => 'draft']);

        $this->assertSame([], $this->myVariances());
    }

    // ------------------------------------------------ §26: sisa kewajiban

    /**
     * Contoh kanonik §26: disetujui 10 KG, diterima 9 KG, outstanding 1 KG.
     */
    public function testOutstandingIsApprovedMinusReceived(): void
    {
        $this->addOrderLine(approved: '10', unit: 'MRTEST-KG');
        $this->addDeliveryLine(shipped: '10', received: '9', withUnits: true);

        $line = $this->myOutstanding()[0];

        $this->assertTrue($line['comparable']);
        $this->assertSame(0, bccomp('1', $line['outstanding'], 6), "outstanding = {$line['outstanding']}");
        $this->assertSame('PARTIALLY_RECEIVED', $line['derived_status']);
    }

    /**
     * §26: beberapa pengiriman menutup satu baris PO. Yang dihitung adalah
     * TOTAL yang diterima, bukan pengiriman terakhir.
     */
    public function testOutstandingAccumulatesAcrossDeliveries(): void
    {
        $this->addOrderLine(approved: '10', unit: 'MRTEST-KG');
        $this->addDeliveryLine(shipped: '4', received: '4', withUnits: true);
        $this->addDeliveryLine(shipped: '6', received: '6', withUnits: true);

        $line = $this->myOutstanding()[0];

        $this->assertSame(0, bccomp('0', $line['outstanding'], 6));
        $this->assertSame('FULFILLED', $line['derived_status']);
    }

    /**
     * §23: kelebihan penerimaan bukan sisa kewajiban — dijepit ke nol, tetapi
     * jumlah yang diterima tetap terbaca apa adanya.
     */
    public function testOverReceiptClampsOutstandingToZero(): void
    {
        $this->addOrderLine(approved: '10', unit: 'MRTEST-KG');
        $this->addDeliveryLine(shipped: '12', received: '12', withUnits: true);

        $line = $this->myOutstanding()[0];

        $this->assertSame(0, bccomp('0', $line['outstanding'], 6));
        $this->assertSame(0, bccomp('12', $line['received'], 6), 'Kelebihannya harus tetap terlihat.');
    }

    public function testNothingReceivedYetIsAwaitingReceipt(): void
    {
        $this->addOrderLine(approved: '10', unit: 'MRTEST-KG');

        $line = $this->myOutstanding()[0];

        $this->assertSame(0, bccomp('10', $line['outstanding'], 6));
        $this->assertSame('AWAITING_RECEIPT', $line['derived_status']);
    }

    /**
     * Inilah bentuk C-02 yang sesungguhnya: status tersimpan berbunyi
     * `completed` sementara penerimaannya kurang. Status turunan yang benar.
     */
    public function testDerivedStatusContradictsStoredStatusWhenShort(): void
    {
        $orderDetailId = $this->addOrderLine(approved: '10', unit: 'MRTEST-KG');
        db_connect()->table('material_order_details')->where('id', $orderDetailId)->update(['status' => 'completed']);
        $this->addDeliveryLine(shipped: '10', received: '9', withUnits: true);

        $line = $this->myOutstanding()[0];

        $this->assertSame('completed', $line['stored_status']);
        $this->assertSame('PARTIALLY_RECEIVED', $line['derived_status'], 'Status turunan harus mengikuti kenyataan, bukan kolomnya.');
    }

    /**
     * §10, §149: qty disetujui (satuan PO) dan qty diterima (satuan gudang)
     * tidak boleh dikurangkan begitu saja bila satuannya berbeda.
     */
    public function testMismatchedUnitsAreNotSubtracted(): void
    {
        $this->addOrderLine(approved: '10', unit: 'MRTEST-GRAM');   // gudang memakai KG
        $this->addDeliveryLine(shipped: '10', received: '9', withUnits: true);

        $line = $this->myOutstanding()[0];

        $this->assertFalse($line['comparable']);
        $this->assertNull($line['outstanding']);
        $this->assertSame('UNKNOWN_UNIT_MISMATCH', $line['derived_status']);
    }

    public function testOpenOutstandingOnlyListsRemainingObligations(): void
    {
        $this->addOrderLine(approved: '10', unit: 'MRTEST-KG');
        $this->addDeliveryLine(shipped: '10', received: '10', withUnits: true);

        $this->assertSame([], $this->receipts->openOutstanding($this->transactionId));
    }

    // ------------------------------------------------------------- bantuan

    /** @return list<array<string, mixed>> */
    private function myVariances(): array
    {
        return $this->receipts->deliveryVariances($this->transactionId);
    }

    /** @return list<array<string, mixed>> */
    private function myOutstanding(): array
    {
        return $this->receipts->outstandingByOrderLine($this->transactionId);
    }

    private function addOrderLine(string $approved, string $unit): int
    {
        $db = db_connect();
        $db->table('material_order_details')->insert([
            'material_order_id' => $this->materialOrderId,
            'material_id'       => $this->detailId,
            'quantity_needed'   => $approved,
            'quantity_ordered'  => $approved,
            'quantity_received' => 0,
            'unit_price'        => 0,
            'total_price'       => 0,
            'unit1'             => $unit,
            'status'            => 'pending',
            'is_manual'         => false,
            'is_others_material' => false,
        ]);

        return (int) $db->insertID();
    }

    private function addDeliveryLine(string $shipped, string $received, bool $withUnits): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_materials')->insert([
            'date'           => date('Y-m-d'),
            'transaction_id' => $this->transactionId,
            'code'           => 'MRTEST-' . uniqid(),
            'status'         => 'confirm',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $this->deliveryId = (int) $db->insertID();

        $db->table('delivery_material_details')->insert([
            'delivery_material_id' => $this->deliveryId,
            'material_id'          => $this->detailId,
            'transaction_id'       => $this->transactionId,
            'qty'                  => $shipped,
            'qty_received'         => $received,
            // Baris lama tidak menyatakan satuannya — itu yang membuat
            // selisihnya tidak dapat dihitung.
            'qty_base'             => $withUnits ? $shipped : null,
            'base_unit_id'         => $withUnits ? $this->kgUnitId : null,
            'unit_id'              => $withUnits ? $this->kgUnitId : null,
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

        foreach (['MRTEST-KG', 'MRTEST-GRAM'] as $name) {
            $db->table('units')->insert(['name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            $unitIds[] = (int) $db->insertID();
        }
        [$this->kgUnitId, $this->gramUnitId] = $unitIds;

        $db->table('subcons')->insert([
            'code' => 'MRTEST-SC', 'name' => 'MRTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'MRTEST-MAT', 'name' => 'MRTEST Material', 'category' => 'Material',
            'unit_id' => $this->kgUnitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $this->productId, 'subcon_id' => $this->subconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->detailId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'MRTEST-TX', 'name_sj' => 'MRTEST', 'subcon_id' => $this->subconId, 'date' => date('Y-m-d'),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        $db->table('material_orders')->insert([
            'order_number' => 'MRTEST-MO', 'purchase_order_id' => $this->transactionId,
            'order_date' => date('Y-m-d'), 'status' => 'pending', 'total_amount' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->materialOrderId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM delivery_material_details WHERE delivery_material_id IN (SELECT id FROM delivery_materials WHERE code LIKE 'MRTEST-%')");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'MRTEST-%'");
        $db->query("DELETE FROM material_order_details WHERE material_order_id IN (SELECT id FROM material_orders WHERE order_number LIKE 'MRTEST-%')");
        $db->query("DELETE FROM material_orders WHERE order_number LIKE 'MRTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'MRTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'MRTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'MRTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'MRTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'MRTEST-%'");
    }
}
