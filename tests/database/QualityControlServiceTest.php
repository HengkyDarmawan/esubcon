<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Services\QualityControlService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §45, §47, §48, §51, §81, §102.
 *
 * Contoh alur §48 dijadikan test langsung:
 *
 *     Produksi 100 -> Tahap 1: good 98, ng 2
 *                  -> Tahap 2: input 98, good 95, ng 3
 *                  -> Tahap 3: input 95, good 90, ng 5
 *     Final good 90, total NG 10
 *
 * Yang paling penting adalah kebalikannya: angka yang MUSTAHIL harus ditolak.
 * Sebelum ada kelas ini tidak ada satu pun pemeriksaan, dan sejak port 6
 * `total_ok3` langsung menjadi stok FG — sehingga satu salah ketik pada tahap
 * akhir menambah persediaan yang tidak pernah diproduksi.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class QualityControlServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private QualityControlService $qc;

    private int $subconId;
    private int $twoStageSubconId;

    /** Checkup contoh §48. */
    private array $checkup = [
        'total_production' => 100,
        'total_ok1' => 98, 'total_ng1' => 2,
        'total_ok2' => 95, 'total_ng2' => 3,
        'total_ok3' => 90, 'total_ng3' => 5,
    ];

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

    // ------------------------------------------------- §45: alur per subcon

    public function testSubconWithThreeStagesUsesItsOwnWorkflow(): void
    {
        $steps = $this->qc->stepsFor($this->subconId);

        $this->assertCount(3, $steps);
        $this->assertSame('Initial Checkup', $steps[0]['stage_name']);
        $this->assertTrue($steps[2]['is_final']);
    }

    /**
     * Inti §45: subcon lain boleh punya jumlah tahap yang berbeda, dan itu
     * tidak boleh memaksa perubahan skema.
     */
    public function testAnotherSubconMayHaveADifferentNumberOfStages(): void
    {
        $steps = $this->qc->stepsFor($this->twoStageSubconId);

        $this->assertCount(2, $steps, 'Dua tahap harus dapat dinyatakan tanpa menambah kolom.');
        $this->assertSame('Final QC', $steps[1]['stage_name']);
        $this->assertTrue($steps[1]['is_final']);
    }

    public function testSubconWithoutOwnWorkflowFallsBackToDefault(): void
    {
        $steps = $this->qc->stepsFor(null);

        $this->assertNotEmpty($steps);
        $this->assertTrue($steps[array_key_last($steps)]['is_final']);
    }

    // --------------------------------------------------- §48: rantai input

    public function testFirstStageInputIsProductionQuantity(): void
    {
        $this->assertSame(0, bccomp('100', $this->qc->inputForSequence($this->checkup, $this->subconId, 1), 0));
    }

    /**
     * §48: input tahap berikutnya berasal dari good tahap sebelumnya — bukan
     * dari angka yang diketik ulang.
     */
    public function testLaterStageInputDerivesFromPreviousStageGood(): void
    {
        $this->assertSame(0, bccomp('98', $this->qc->inputForSequence($this->checkup, $this->subconId, 2), 0));
        $this->assertSame(0, bccomp('95', $this->qc->inputForSequence($this->checkup, $this->subconId, 3), 0));
    }

    public function testCanonicalFlowIsAccepted(): void
    {
        $this->qc->assertStageIsPossible($this->checkup, $this->subconId, 1, 98, 2);
        $this->qc->assertStageIsPossible($this->checkup, $this->subconId, 2, 95, 3);
        $this->qc->assertStageIsPossible($this->checkup, $this->subconId, 3, 90, 5);

        $this->addToAssertionCount(1);
    }

    // ------------------------------------------- §102: aritmetika mustahil

    /**
     * Barang tidak dapat bertambah di dalam pemeriksaan.
     */
    public function testGoodPlusNgCannotExceedStageInput(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/melebihi yang masuk ke tahap ini/');

        $this->qc->assertStageIsPossible($this->checkup, $this->subconId, 1, 99, 2);   // 101 dari 100
    }

    /**
     * Inilah bentuk yang paling berbahaya: tahap akhir langsung menjadi stok FG
     * (§51), sehingga angka mustahil di sini menambah persediaan yang tidak
     * pernah ada.
     */
    public function testFinalStageCannotProduceMoreGoodThanItReceived(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->qc->assertStageIsPossible($this->checkup, $this->subconId, 3, 96, 0);   // input hanya 95
    }

    public function testNegativeQuantitiesAreRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->qc->assertStageIsPossible($this->checkup, $this->subconId, 1, 98, -2);
    }

    /**
     * Jumlah yang KURANG dari input dibiarkan sah: sisa yang belum diperiksa
     * memang mungkin ada, dan menolaknya akan memaksa operator mengarang angka.
     */
    public function testPartiallyInspectedStageIsAllowed(): void
    {
        $this->qc->assertStageIsPossible($this->checkup, $this->subconId, 1, 50, 10);

        $this->addToAssertionCount(1);
    }

    // ---------------------------------------------- §51/§102: kapan FG boleh

    public function testFinalStageIsRecognised(): void
    {
        $this->qc->assertFinalStage($this->subconId, 3);

        $this->addToAssertionCount(1);
    }

    public function testNonFinalStageCannotCreateFinishedGoods(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/hanya boleh masuk persediaan setelah/');

        $this->qc->assertFinalStage($this->subconId, 2);
    }

    /**
     * Pada subcon dua tahap, yang final adalah tahap KEDUA — bukan tahap ketiga
     * yang memang tidak ada. Ini yang tidak mungkin benar selama jumlah tahap
     * dipahat di kode.
     */
    public function testFinalStageFollowsTheSubconWorkflow(): void
    {
        $this->qc->assertFinalStage($this->twoStageSubconId, 2);

        $this->addToAssertionCount(1);
    }

    // ------------------------------------------------------- rekap & yield

    public function testStageSummaryShowsWhatIsStillUnaccounted(): void
    {
        $summary = $this->qc->stageSummary($this->checkup, $this->subconId);

        $this->assertCount(3, $summary);
        $this->assertSame(0, bccomp('100', $summary[0]['input'], 0));
        $this->assertSame(0, bccomp('0', $summary[0]['unaccounted'], 0));

        // 95 masuk tahap 3, 90 good + 5 ng -> tidak ada sisa.
        $this->assertSame(0, bccomp('95', $summary[2]['input'], 0));
        $this->assertSame(0, bccomp('0', $summary[2]['unaccounted'], 0));
    }

    public function testUnaccountedIsVisibleWhenStageIsIncomplete(): void
    {
        $checkup = array_merge($this->checkup, ['total_ok1' => 50, 'total_ng1' => 10]);

        $summary = $this->qc->stageSummary($checkup, $this->subconId);

        $this->assertSame(0, bccomp('40', $summary[0]['unaccounted'], 0), 'Sisa yang belum diperiksa harus terlihat.');
    }

    /** §81: yield adalah final good / input produksi, bukan konsumsi material (§44). */
    public function testYieldPercent(): void
    {
        $this->assertSame(0, bccomp('90.00', $this->qc->yieldPercent($this->checkup, $this->subconId), 2));
    }

    public function testYieldIsUnknownWhenNothingWasProduced(): void
    {
        $this->assertNull($this->qc->yieldPercent(['total_production' => 0], $this->subconId));
    }

    // ------------------------------------------------------------- bantuan

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach (['QCTEST-SC3', 'QCTEST-SC2'] as $code) {
            $db->table('subcons')->insert([
                'code' => $code, 'name' => $code, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $ids[] = (int) $db->insertID();
        }
        [$this->subconId, $this->twoStageSubconId] = $ids;

        $this->addWorkflow($this->subconId, [
            [1, 'Initial Checkup', false, 1],
            [2, 'QC Stage 2', false, 2],
            [3, 'Final QC', true, 3],
        ]);

        // §45: subcon yang hanya punya dua tahap.
        $this->addWorkflow($this->twoStageSubconId, [
            [1, 'Initial Checkup', false, 1],
            [2, 'Final QC', true, 3],
        ]);
    }

    /** @param list<array{0:int,1:string,2:bool,3:int|null}> $steps */
    private function addWorkflow(int $subconId, array $steps): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('quality_workflows')->insert([
            'subcon_id'      => $subconId,
            'name'           => 'QCTEST Workflow',
            'revision'       => 1,
            'effective_from' => date('Y-m-d'),
            'status'         => 'active',
            'created_at'     => $now,
            'updated_at'     => $now,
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

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM quality_workflow_steps WHERE quality_workflow_id IN (SELECT id FROM quality_workflows WHERE name = 'QCTEST Workflow')");
        $db->query("DELETE FROM quality_workflows WHERE name = 'QCTEST Workflow'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'QCTEST-%'");
    }
}
