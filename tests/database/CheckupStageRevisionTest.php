<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Services\QualityControlService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §45, §48, §49, §102, §142.
 *
 * §49 menyatakannya harfiah:
 *
 *   > Riwayat QC yang sudah final tidak boleh ditimpa. Simpan Revisi 0,
 *   > Revisi 1. Sistem boleh menandai revisi terakhir sebagai yang berlaku,
 *   > tetapi nilai lama tetap dapat diaudit.
 *
 * Sebelum port ini, koreksi menimpa nilai lama — sekali operator memperbaiki
 * hitungan, angka sebelumnya hilang selamanya. Padahal justru selisih itulah
 * yang perlu dijelaskan.
 *
 * §45 juga baru separuh terpenuhi sebelumnya: bentuk alurnya sudah data, tetapi
 * ANGKANYA masih tersimpan di tiga kolom tetap — sehingga alur berempat tahap
 * tidak punya tempat menyimpan hasilnya sama sekali.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class CheckupStageRevisionTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private QualityControlService $qc;

    private int $subconId;
    private int $fourStageSubconId;
    private int $checkupId;
    private int $fourStageCheckupId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->qc = ServiceFactory::qualityControlService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------------ §49: revisi

    public function testFirstRecordIsRevisionZero(): void
    {
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 98, ng: 2);

        $current = $this->qc->currentStage($this->checkupId, 1);

        $this->assertSame(0, (int) $current['revision']);
        $this->assertSame(0, bccomp('98', $current['good_qty'], 0));
    }

    /**
     * Inti §49: koreksi TIDAK menimpa — nilai lama tetap ada dan tetap terbaca.
     */
    public function testCorrectionKeepsThePreviousValueReadable(): void
    {
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 98, ng: 2);
        $this->qc->recordStage(
            $this->checkupId,
            $this->subconId,
            1,
            good: 97,
            ng: 3,
            revisionReason: 'Salah hitung',
        );

        $revisions = $this->qc->stageRevisions($this->checkupId, 1);

        $this->assertCount(2, $revisions, 'Revisi menambah baris, bukan menimpa.');
        $this->assertSame(1, (int) $revisions[0]['revision']);
        $this->assertSame(0, bccomp('97', $revisions[0]['good_qty'], 0), 'Revisi terakhir yang berlaku.');
        $this->assertSame(0, bccomp('98', $revisions[1]['good_qty'], 0), 'Nilai lama tetap dapat diaudit.');
        $this->assertSame('Salah hitung', $revisions[0]['revision_reason']);
    }

    /** Yang berlaku selalu revisi tertinggi. */
    public function testCurrentStageReturnsTheHighestRevision(): void
    {
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 98, ng: 2);
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 97, ng: 3, revisionReason: 'a');
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 96, ng: 4, revisionReason: 'b');

        $this->assertSame(2, (int) $this->qc->currentStage($this->checkupId, 1)['revision']);
        $this->assertSame(0, bccomp('96', $this->qc->currentStage($this->checkupId, 1)['good_qty'], 0));
    }

    /**
     * Koreksi tanpa alasan tidak dapat dibedakan dari salah ketik yang kedua.
     */
    public function testCorrectionWithoutAReasonIsRejected(): void
    {
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 98, ng: 2);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/memerlukan alasan/');

        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 97, ng: 3);
    }

    public function testFirstRecordNeedsNoReason(): void
    {
        $id = $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 98, ng: 2);

        $this->assertGreaterThan(0, $id);
    }

    // ------------------------------------------------ §48: rantai antar tahap

    /**
     * §48: input tahap berikutnya berasal dari good tahap sebelumnya.
     */
    public function testLaterStageInputComesFromThePreviousStage(): void
    {
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 98, ng: 2);
        $this->qc->recordStage($this->checkupId, $this->subconId, 2, good: 95, ng: 3);

        $this->assertSame(0, bccomp('98', $this->qc->currentStage($this->checkupId, 2)['input_qty'], 0));
    }

    /**
     * Koreksi pada tahap sebelumnya harus menular ke input tahap berikutnya —
     * kalau tidak, rantai §48 putus tanpa ketahuan.
     */
    public function testCorrectingAnEarlierStageChangesTheNextStageInput(): void
    {
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 98, ng: 2);
        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 90, ng: 10, revisionReason: 'Salah hitung');

        $this->qc->recordStage($this->checkupId, $this->subconId, 2, good: 88, ng: 2);

        $this->assertSame(0, bccomp('90', $this->qc->currentStage($this->checkupId, 2)['input_qty'], 0));
    }

    /** §102: barang tidak dapat bertambah di dalam pemeriksaan. */
    public function testImpossibleArithmeticIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/melebihi yang masuk ke tahap ini/');

        $this->qc->recordStage($this->checkupId, $this->subconId, 1, good: 99, ng: 2);
    }

    // -------------------------------------------- §45: alur lebih dari tiga

    /**
     * Inilah yang tidak mungkin sebelum port ini: alur berempat tahap punya
     * tempat menyimpan hasilnya, termasuk tahap keempat yang tidak punya
     * `legacy_slot`.
     */
    public function testFourthStageCanBeRecordedDespiteHavingNoLegacyColumn(): void
    {
        $this->qc->recordStage($this->fourStageCheckupId, $this->fourStageSubconId, 1, good: 98, ng: 2);
        $this->qc->recordStage($this->fourStageCheckupId, $this->fourStageSubconId, 2, good: 95, ng: 3);
        $this->qc->recordStage($this->fourStageCheckupId, $this->fourStageSubconId, 3, good: 92, ng: 3);
        $this->qc->recordStage($this->fourStageCheckupId, $this->fourStageSubconId, 4, good: 90, ng: 2);

        $fourth = $this->qc->currentStage($this->fourStageCheckupId, 4);

        $this->assertNotNull($fourth, '§45: tahap keempat harus dapat disimpan.');
        $this->assertSame(0, bccomp('92', $fourth['input_qty'], 0));
        $this->assertSame(0, bccomp('90', $fourth['good_qty'], 0));
    }

    public function testSummaryShowsWhichStagesAreStillUnrecorded(): void
    {
        $this->qc->recordStage($this->fourStageCheckupId, $this->fourStageSubconId, 1, good: 98, ng: 2);

        $summary = $this->qc->stageSummaryFromStages($this->fourStageCheckupId, $this->fourStageSubconId);

        $this->assertCount(4, $summary);
        $this->assertTrue($summary[0]['recorded']);
        $this->assertFalse($summary[3]['recorded'], 'Tahap yang belum diperiksa tidak boleh tampak sudah.');
        $this->assertNull($summary[3]['good']);
    }

    public function testUnknownStageIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->qc->recordStage($this->checkupId, $this->subconId, 9, good: 1, ng: 0);
    }

    // ------------------------------------------------------------- bantuan

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach (['CSTEST-SC3', 'CSTEST-SC4'] as $code) {
            $db->table('subcons')->insert([
                'code' => $code, 'name' => $code, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $subconIds[] = (int) $db->insertID();
        }
        [$this->subconId, $this->fourStageSubconId] = $subconIds;

        $this->addWorkflow($this->subconId, [
            [1, 'Initial Checkup', false, 1],
            [2, 'QC Stage 2', false, 2],
            [3, 'Final QC', true, 3],
        ]);

        // §45: alur berempat tahap — yang keempat sengaja tanpa legacy_slot,
        // karena kolom lama memang hanya menyediakan tiga.
        $this->addWorkflow($this->fourStageSubconId, [
            [1, 'Initial Checkup', false, 1],
            [2, 'QC Stage 2', false, 2],
            [3, 'QC Stage 3', false, 3],
            [4, 'Final QC', true, null],
        ]);

        $this->checkupId          = $this->addCheckup($this->subconId, 'CSTEST-LOT-3');
        $this->fourStageCheckupId = $this->addCheckup($this->fourStageSubconId, 'CSTEST-LOT-4');
    }

    /** @param list<array{0:int,1:string,2:bool,3:int|null}> $steps */
    private function addWorkflow(int $subconId, array $steps): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('quality_workflows')->insert([
            'subcon_id' => $subconId, 'name' => 'CSTEST Workflow', 'revision' => 1,
            'effective_from' => date('Y-m-d'), 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $workflowId = (int) $db->insertID();

        foreach ($steps as [$sequence, $name, $isFinal, $slot]) {
            $db->query(
                'INSERT INTO quality_workflow_steps
                     (quality_workflow_id, sequence, stage_name, is_final, legacy_slot, created_at, updated_at)
                 VALUES (?, ?, ?, ' . ($isFinal ? 'true' : 'false') . ', ?, NOW(), NOW())',
                [$workflowId, $sequence, $name, $slot],
            );
        }
    }

    private function addCheckup(int $subconId, string $lot): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('employees')->insert([
            'code' => 'CSTEST-EMP-' . $subconId, 'name' => 'CSTEST Emp', 'position' => 'Operator',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $employeeId = (int) $db->insertID();

        $db->table('machines')->insert([
            'code' => 'CSTEST-MCH-' . $subconId, 'name' => 'CSTEST Machine',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $machineId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'CSTEST-FG-' . $subconId, 'name' => 'CSTEST FG', 'category' => 'FG',
            'quantity' => 0, 'status' => '1', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $productId, 'subcon_id' => $subconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $stockId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'CSTEST-TX-' . $subconId, 'name_sj' => 'CSTEST', 'subcon_id' => $subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $transactionId = (int) $db->insertID();

        $db->table('checkups')->insert([
            'date_fix' => date('Y-m-d'), 'date_use' => date('Y-m-d'),
            'employee_id' => $employeeId, 'machine_id' => $machineId,
            'transaction_id' => $transactionId, 'product_id' => $stockId,
            'total_production' => 100, 'total_ok1' => 0, 'total_ng1' => 0,
            'status' => 1, 'lot_produksi' => $lot,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type = 'checkup_stage'");
        $db->query("DELETE FROM checkup_stages WHERE checkup_id IN (SELECT id FROM checkups WHERE lot_produksi LIKE 'CSTEST-%')");
        $db->query("DELETE FROM checkups WHERE lot_produksi LIKE 'CSTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'CSTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'CSTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'CSTEST-%'");
        $db->query("DELETE FROM machines WHERE code LIKE 'CSTEST-%'");
        $db->query("DELETE FROM employees WHERE code LIKE 'CSTEST-%'");
        $db->query("DELETE FROM quality_workflow_steps WHERE quality_workflow_id IN (SELECT id FROM quality_workflows WHERE name = 'CSTEST Workflow')");
        $db->query("DELETE FROM quality_workflows WHERE name = 'CSTEST Workflow'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'CSTEST-%'");
    }
}
