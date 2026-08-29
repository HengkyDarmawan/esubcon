<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\FgRejectionDisposition;
use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleException;
use App\Services\FgReceiptService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §56, §57, §58, §102, §132.
 *
 * Contoh kanonik §132 dijadikan test langsung:
 *
 *     Target schedule    = 100
 *     Subcon mengirim    =  10
 *     IRC menerima fisik =  10
 *     IRC menerima baik  =   8
 *     IRC menolak        =   2
 *
 *     Terpenuhi   = 8      (BUKAN 10)
 *     Outstanding = 92
 *     Stok FG IRC = +8     (BUKAN +10)
 *     Yang 2 masuk karantina
 *
 * §58 menutupnya: "Jangan diam-diam menambahkan barang tolak ke stok FG IRC
 * normal." Itu yang paling banyak dijaga di berkas ini.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class FgReceiptServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private FgReceiptService $receipts;

    private int $subconId;
    private int $mainSubconId;
    private int $unitId;
    private int $mainProductId;
    private int $subconStockId;
    private int $ircStockId;
    private int $transactionId;
    private int $deliveryId;
    private int $detailId;

    /** @var int|null subcon utama sebelum test, untuk dipulihkan */
    private ?int $previousMainId = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->receipts = ServiceFactory::fgReceiptService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------- §57: tiga kuantitas

    /**
     * Contoh kanonik §132: kirim 10, terima fisik 10, terima baik 8, tolak 2.
     */
    public function testAcceptanceSplitsReceivedIntoAcceptedAndRejected(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8',
            rejectNote: 'Jahitan tidak rapi');

        $row = $this->detailRow();

        $this->assertSame(0, bccomp('10', $row['qty_received'], 6));
        $this->assertSame(0, bccomp('8', $row['qty_accepted'], 6));
        $this->assertSame(0, bccomp('2', $row['qty_rejected'], 6));
    }

    /** §102: barang tidak dapat bertambah di dalam pemeriksaan penerimaan. */
    public function testAcceptedCannotExceedReceived(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak boleh melebihi yang diterima fisik/');

        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '11');
    }

    public function testNegativeQuantitiesAreRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '-1');
    }

    public function testFullAcceptanceLeavesNothingRejected(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '10');

        $this->assertSame(0, bccomp('0', $this->detailRow()['qty_rejected'], 6));
        $this->assertSame([], $this->receipts->quarantined($this->transactionId));
    }

    // ----------------------------------------------------- §58: karantina

    /** Barang tolak tidak lenyap, dan tidak pula langsung menjadi stok baik. */
    public function testRejectedGoodsGoToQuarantine(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8',
            rejectNote: 'Cacat jahitan');

        $quarantined = $this->receipts->quarantined($this->transactionId);

        $this->assertCount(1, $quarantined);
        $this->assertSame(0, bccomp('2', $quarantined[0]['qty'], 6));
        $this->assertSame('Cacat jahitan', $quarantined[0]['reason']);
    }

    /**
     * Inti §58: hanya "diterima dengan penyimpangan" yang memasukkan barang
     * tolak ke stok FG IRC — dan itu pun sebagai keputusan yang tercatat.
     */
    public function testOnlyAcceptWithDeviationAddsRejectedGoodsToIrcStock(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8');
        $rejectionId = (int) $this->receipts->quarantined($this->transactionId)[0]['id'];

        $before = $this->ircStock();

        $this->receipts->decideDisposition($rejectionId, FgRejectionDisposition::SCRAP, 'Tidak dapat diperbaiki');

        $this->assertSame(0, bccomp($before, $this->ircStock(), 6), 'Barang yang dimusnahkan tidak boleh menambah stok.');
    }

    public function testAcceptWithDeviationAddsToIrcStock(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8');
        $rejectionId = (int) $this->receipts->quarantined($this->transactionId)[0]['id'];

        $before = $this->ircStock();

        $this->receipts->decideDisposition(
            $rejectionId,
            FgRejectionDisposition::ACCEPT_WITH_DEVIATION,
            'Masih dapat dipakai',
        );

        $this->assertSame(0, bccomp(bcadd($before, '2', 6), $this->ircStock(), 6));

        $movement = db_connect()->table('inventory_movements')
            ->where('main_product_detail_id', $this->ircStockId)
            ->where('movement_type', InventoryMovementType::FG_RECEIPT_IRC->value)
            ->orderBy('id', 'DESC')
            ->get()->getFirstRow('array');

        $this->assertStringContainsString('penyimpangan', (string) $movement['note'], 'Sebabnya harus terbaca.');
    }

    /** Karantina adalah keadaan awal, bukan keputusan. */
    public function testDecidingQuarantineIsRejected(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8');
        $rejectionId = (int) $this->receipts->quarantined($this->transactionId)[0]['id'];

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/bukan keputusan/');

        $this->receipts->decideDisposition($rejectionId, FgRejectionDisposition::QUARANTINE);
    }

    /** §66: keputusan yang sudah diambil tidak disunting diam-diam. */
    public function testDecidedDispositionCannotBeSilentlyChanged(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8');
        $rejectionId = (int) $this->receipts->quarantined($this->transactionId)[0]['id'];

        $this->receipts->decideDisposition($rejectionId, FgRejectionDisposition::SCRAP);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/memerlukan revisi/');

        $this->receipts->decideDisposition($rejectionId, FgRejectionDisposition::ACCEPT_WITH_DEVIATION);
    }

    public function testDecidedRejectionLeavesQuarantine(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8');
        $rejectionId = (int) $this->receipts->quarantined($this->transactionId)[0]['id'];

        $this->receipts->decideDisposition($rejectionId, FgRejectionDisposition::RETURN_TO_SUBCON);

        $this->assertSame([], $this->receipts->quarantined($this->transactionId));
    }

    // ------------------------------------------- §56: pemenuhan schedule

    /**
     * Inti §56: pemenuhan dihitung dari yang DITERIMA BAIK, bukan yang dikirim
     * maupun yang diterima fisik. Contoh §132: target 100, terima baik 8,
     * outstanding 92.
     */
    public function testFulfillmentCountsAcceptedOnly(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8');

        $row = $this->fulfillmentRow();

        $this->assertSame(0, bccomp('100', $row['scheduled'], 6));
        $this->assertSame(0, bccomp('10', $row['shipped'], 6));
        $this->assertSame(0, bccomp('10', $row['received'], 6));
        $this->assertSame(0, bccomp('8', $row['accepted'], 6));
        $this->assertSame(0, bccomp('2', $row['rejected'], 6));
        $this->assertSame(0, bccomp('92', $row['outstanding'], 6), '§57: yang ditolak tidak memenuhi schedule.');
    }

    /** §23: kelebihan penerimaan bukan kekurangan. */
    public function testOutstandingIsClampedToZero(): void
    {
        db_connect()->table('delivery_product_details')->where('id', $this->detailId)->update(['qty' => 120]);
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '120', acceptedQty: '120');

        $this->assertSame(0, bccomp('0', $this->fulfillmentRow()['outstanding'], 6));
    }

    /**
     * Pengiriman yang belum dikonfirmasi belum memenuhi apa pun (§24).
     *
     * Statusnya `pending`, bukan `draft`: `delivery_products` punya CHECK
     * constraint yang hanya mengizinkan `pending` dan `confirm`.
     */
    public function testUnconfirmedDeliveryDoesNotCountTowardsFulfilment(): void
    {
        $this->receipts->recordAcceptance($this->detailId, receivedQty: '10', acceptedQty: '8');
        db_connect()->table('delivery_products')->where('id', $this->deliveryId)->update(['status' => 'pending']);

        $this->assertSame([], $this->receipts->fulfillmentOf($this->transactionId));
    }

    // ------------------------------------------------------------- bantuan

    /** @return array<string, mixed> */
    private function detailRow(): array
    {
        return db_connect()->table('delivery_product_details')
            ->where('id', $this->detailId)->get()->getFirstRow('array');
    }

    /** @return array<string, mixed> */
    private function fulfillmentRow(): array
    {
        $rows = $this->receipts->fulfillmentOf($this->transactionId);
        $this->assertNotEmpty($rows, 'Pemenuhan schedule tidak boleh kosong.');

        return $rows[0];
    }

    private function ircStock(): string
    {
        return ServiceFactory::inventoryAvailabilityService()->onHand($this->ircStockId);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'FGTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        // §3: PT IRC adalah satu-satunya perusahaan utama. Yang ada dipinjam
        // sementara supaya test tidak bergantung pada data produksi.
        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];
        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'FGTEST-IRC', 'name' => 'FGTEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'FGTEST-SC', 'name' => 'FGTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'FGTEST-FG', 'name' => 'FGTEST FG', 'category' => 'FG',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainProductId = (int) $db->insertID();

        foreach ([$this->subconId, $this->mainSubconId] as $owner) {
            $db->table('main_product_details')->insert([
                'main_product_id' => $this->mainProductId, 'subcon_id' => $owner, 'quantity' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stockIds[] = (int) $db->insertID();
        }
        [$this->subconStockId, $this->ircStockId] = $stockIds;

        $db->table('transactions')->insert([
            'code' => 'FGTEST-TX', 'name_sj' => 'FGTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        // Target schedule 100 pcs — contoh §132.
        $db->table('transaction_details')->insert([
            'transaction_id' => $this->transactionId,
            'product_id'     => $this->subconStockId,
            'code'           => 'FGTEST-DET',
            'qty'            => 100,
            'description'    => 'FGTEST',
            'total'          => 0,
            'balance'        => 0,
            'created_by'     => 1,
            'updated_by'     => 1,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        $db->table('delivery_products')->insert([
            'date' => date('Y-m-d'), 'code' => 'FGTEST-DLV', 'status' => 'confirm',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->deliveryId = (int) $db->insertID();

        $db->table('delivery_product_details')->insert([
            'delivery_product_id' => $this->deliveryId,
            'product_id'          => $this->subconStockId,
            'transaction_id'      => $this->transactionId,
            'qty'                 => 10,
            'qty_received'        => 0,
            'price'               => 0,
            'price_service'       => 0,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $this->detailId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type IN ('fg_rejection','delivery_product_detail')");
        $db->query("DELETE FROM fg_rejections WHERE delivery_product_detail_id IN (SELECT dpd.id FROM delivery_product_details dpd JOIN delivery_products dp ON dp.id = dpd.delivery_product_id WHERE dp.code LIKE 'FGTEST-%')");
        $db->query("DELETE FROM delivery_product_details WHERE delivery_product_id IN (SELECT id FROM delivery_products WHERE code LIKE 'FGTEST-%')");
        $db->query("DELETE FROM delivery_products WHERE code LIKE 'FGTEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'FGTEST-%')");
        $db->query("DELETE FROM transaction_details WHERE transaction_id IN (SELECT id FROM transactions WHERE code LIKE 'FGTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'FGTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'FGTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'FGTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'FGTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'FGTEST-%'");

        // Pulihkan subcon utama yang sebenarnya.
        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
