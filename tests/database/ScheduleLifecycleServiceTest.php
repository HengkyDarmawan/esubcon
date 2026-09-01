<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\ScheduleLifecycle;
use App\Exceptions\BusinessRuleException;
use App\Services\ScheduleLifecycleService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §19, §53, §56, §70, §71.
 *
 * §19 meminta satu daur hidup schedule. Yang paling menentukan adalah definisi
 * COMPLETED-nya:
 *
 *   > Schedule fulfilled according to Accepted FG Receipt by IRC.
 *
 * Bukan "sudah dikirim", dan bukan pula "sudah diterima fisik". Test di berkas
 * ini menjaga perbedaan itu — karena di situlah schedule paling mudah tampak
 * selesai padahal belum.
 *
 * Daur hidupnya DITURUNKAN, bukan disimpan (§70, §71). Karena itu tidak ada
 * satu pun test di sini yang menulis kolom status: seluruhnya mengubah
 * KEJADIAN, lalu memeriksa statusnya ikut bergerak.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class ScheduleLifecycleServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private ScheduleLifecycleService $lifecycle;

    private int $subconId;
    private int $mainSubconId;
    private int $unitId;
    private int $fgStockId;
    private int $transactionId;
    private int $deliveryDetailId;

    private ?int $previousMainId = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->lifecycle = ServiceFactory::scheduleLifecycleService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // -------------------------------------------------------- §19: keadaan

    /** Belum dilepas selama alur materialnya belum berjalan. */
    public function testScheduleStartsAsDraft(): void
    {
        $this->assertSame(ScheduleLifecycle::DRAFT, $this->lifecycle->statusOf($this->transactionId));
    }

    public function testScheduleBecomesReleasedOnceMaterialFlowStarts(): void
    {
        $this->release();

        $this->assertSame(ScheduleLifecycle::RELEASED, $this->lifecycle->statusOf($this->transactionId));
    }

    /** §19: berjalan begitu produksi tercatat. */
    public function testProductionMovesScheduleToInProgress(): void
    {
        $this->release();
        $this->addCheckup();

        $this->assertSame(ScheduleLifecycle::IN_PROGRESS, $this->lifecycle->statusOf($this->transactionId));
    }

    /**
     * §53: schedule dapat dipenuhi dari stok FG yang sudah ada, tanpa produksi
     * baru. Penerimaan sebagian karena itu juga menandakan sudah berjalan.
     */
    public function testPartialAcceptanceAlsoMovesScheduleToInProgress(): void
    {
        $this->release();
        $this->accept(received: '10', accepted: '8');

        $this->assertSame(ScheduleLifecycle::IN_PROGRESS, $this->lifecycle->statusOf($this->transactionId));
    }

    // ------------------------------------------------- §19/§56: COMPLETED

    /**
     * Inti §19: selesai ditentukan oleh yang DITERIMA BAIK.
     */
    public function testScheduleCompletesOnlyWhenAcceptedCoversTheTarget(): void
    {
        $this->release();
        $this->accept(received: '100', accepted: '100');

        $this->assertSame(ScheduleLifecycle::COMPLETED, $this->lifecycle->statusOf($this->transactionId));
    }

    /**
     * Bentuk yang paling mudah keliru: seluruh target sudah DIKIRIM dan
     * diterima fisik, tetapi sebagian ditolak. Schedule BELUM selesai (§57).
     */
    public function testFullyShippedButPartlyRejectedIsNotCompleted(): void
    {
        $this->release();
        $this->accept(received: '100', accepted: '95');

        $this->assertSame(
            ScheduleLifecycle::IN_PROGRESS,
            $this->lifecycle->statusOf($this->transactionId),
            '§57: yang ditolak tidak memenuhi schedule.',
        );
    }

    /** Schedule tanpa satu pun pengiriman tidak boleh dinyatakan selesai. */
    public function testScheduleWithoutDeliveriesIsNeverCompleted(): void
    {
        $this->release();
        db_connect()->table('delivery_products')->where('code', 'SLTEST-DLV')->update(['status' => 'pending']);

        $this->assertNotSame(ScheduleLifecycle::COMPLETED, $this->lifecycle->statusOf($this->transactionId));
    }

    // ------------------------------------------------------------- §19: VOID

    public function testCancelledScheduleIsVoidRegardlessOfProgress(): void
    {
        $this->release();
        $this->addCheckup();

        db_connect()->table('transactions')->where('id', $this->transactionId)->update(['status_cancel' => 1]);

        $this->assertSame(ScheduleLifecycle::VOID, $this->lifecycle->statusOf($this->transactionId));
    }

    /**
     * §19: pembatalan hanya wajar bila belum ada transaksi hilir yang berarti.
     */
    public function testUnstartedScheduleMayBeVoided(): void
    {
        $this->lifecycle->assertVoidable($this->transactionId);

        $this->addToAssertionCount(1);
    }

    public function testStartedScheduleCannotBeVoided(): void
    {
        $this->release();
        $this->addCheckup();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/Gunakan revisi/');

        $this->lifecycle->assertVoidable($this->transactionId);
    }

    // ------------------------------------------------------ §70/§71: turunan

    /**
     * Bukti bahwa statusnya diturunkan: tidak ada kolom status yang disentuh,
     * namun status ikut bergerak begitu kejadiannya berubah.
     */
    public function testStatusFollowsEventsWithoutAnyStatusColumnBeingWritten(): void
    {
        $this->release();
        $this->assertSame(ScheduleLifecycle::RELEASED, $this->lifecycle->statusOf($this->transactionId));

        $this->accept(received: '100', accepted: '100');

        $this->assertSame(
            ScheduleLifecycle::COMPLETED,
            $this->lifecycle->statusOf($this->transactionId),
            'Status berubah karena penerimaan, bukan karena kolom ditulis.',
        );
    }

    public function testSummaryCarriesLabelAndFulfilment(): void
    {
        $this->release();
        $this->accept(received: '10', accepted: '8');

        $summary = $this->lifecycle->summaryOf($this->transactionId);

        $this->assertSame(ScheduleLifecycle::IN_PROGRESS, $summary['status']);
        $this->assertSame('Berjalan', $summary['label']);
        $this->assertTrue($summary['is_open']);
        $this->assertNotEmpty($summary['fulfillment']);
    }

    public function testMissingScheduleIsReported(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->lifecycle->statusOf(999999);
    }

    /** Satu schedule yang hilang tidak boleh menggagalkan seluruh daftar. */
    public function testBatchSkipsMissingSchedulesWithoutFailing(): void
    {
        $statuses = $this->lifecycle->statusFor([$this->transactionId, 999999]);

        $this->assertArrayHasKey($this->transactionId, $statuses);
        $this->assertArrayNotHasKey(999999, $statuses);
    }

    // ------------------------------------------------------------- bantuan

    /** Lepas schedule: alur materialnya mulai berjalan (§19, §21). */
    private function release(): void
    {
        db_connect()->table('transactions')
            ->where('id', $this->transactionId)
            ->update(['status_sj' => 3]);
    }

    private function accept(string $received, string $accepted): void
    {
        ServiceFactory::fgReceiptService()->recordAcceptance($this->deliveryDetailId, $received, $accepted);
    }

    private function addCheckup(): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('employees')->insert([
            'code' => 'SLTEST-EMP', 'name' => 'SLTEST Emp', 'position' => 'Operator',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $employeeId = (int) $db->insertID();

        $db->table('machines')->insert([
            'code' => 'SLTEST-MCH', 'name' => 'SLTEST Machine',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $machineId = (int) $db->insertID();

        $db->table('checkups')->insert([
            'date_fix' => date('Y-m-d'), 'date_use' => date('Y-m-d'),
            'employee_id' => $employeeId, 'machine_id' => $machineId,
            'transaction_id' => $this->transactionId, 'product_id' => $this->fgStockId,
            'total_production' => 10, 'total_ok1' => 10, 'total_ng1' => 0,
            'status' => 1, 'lot_produksi' => 'SLTEST-LOT',
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'SLTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];
        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'SLTEST-IRC', 'name' => 'SLTEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'SLTEST-SC', 'name' => 'SLTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'SLTEST-FG', 'name' => 'SLTEST FG', 'category' => 'FG',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $productId, 'subcon_id' => $this->subconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->fgStockId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $productId, 'subcon_id' => $this->mainSubconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $db->table('transactions')->insert([
            'code' => 'SLTEST-TX', 'name_sj' => 'SLTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'status_sj' => 0, 'status_cancel' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        // Target schedule 100 pcs.
        $db->table('transaction_details')->insert([
            'transaction_id' => $this->transactionId, 'product_id' => $this->fgStockId,
            'code' => 'SLTEST-DET', 'qty' => 100, 'description' => 'SLTEST',
            'total' => 0, 'balance' => 0, 'created_by' => 1, 'updated_by' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $db->table('delivery_products')->insert([
            'date' => date('Y-m-d'), 'code' => 'SLTEST-DLV', 'status' => 'confirm',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        $db->table('delivery_product_details')->insert([
            'delivery_product_id' => $deliveryId, 'product_id' => $this->fgStockId,
            'transaction_id' => $this->transactionId, 'qty' => 100, 'qty_received' => 0,
            'qty_accepted' => 0, 'qty_rejected' => 0,
            'price' => 0, 'price_service' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->deliveryDetailId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type IN ('fg_rejection','delivery_product_detail')");
        $db->query("DELETE FROM fg_rejections WHERE delivery_product_detail_id IN (SELECT dpd.id FROM delivery_product_details dpd JOIN delivery_products dp ON dp.id = dpd.delivery_product_id WHERE dp.code LIKE 'SLTEST-%')");
        $db->query("DELETE FROM delivery_product_details WHERE delivery_product_id IN (SELECT id FROM delivery_products WHERE code LIKE 'SLTEST-%')");
        $db->query("DELETE FROM delivery_products WHERE code LIKE 'SLTEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'SLTEST-%')");
        $db->query("DELETE FROM checkups WHERE lot_produksi LIKE 'SLTEST-%'");
        $db->query("DELETE FROM transaction_details WHERE transaction_id IN (SELECT id FROM transactions WHERE code LIKE 'SLTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'SLTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'SLTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'SLTEST-%'");
        $db->query("DELETE FROM machines WHERE code LIKE 'SLTEST-%'");
        $db->query("DELETE FROM employees WHERE code LIKE 'SLTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'SLTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'SLTEST-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
