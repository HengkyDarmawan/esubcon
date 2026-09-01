<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Services\QualityWorkflowService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §45, §51, §68, §90.
 *
 * §45 membolehkan tiap subcon punya alur pemeriksaan sendiri, dan port 10
 * memindahkan bentuknya ke data. Tetapi alur hanya lahir dari seeder —
 * kemampuan yang tidak dapat dicapai siapa pun sama saja dengan tidak ada.
 *
 * Yang dikunci di berkas ini bukan "barisnya tersimpan", melainkan tiga hal yang
 * menentukan apakah alurnya dapat dipercaya:
 *
 *   - perubahan adalah REVISI: catatan QC yang sudah terjadi tidak berubah
 *     artinya karena alurnya diperbarui (§90);
 *   - tepat satu tahap akhir, dan ia benar-benar yang terakhir (§51);
 *   - tahap keempat dan seterusnya boleh ada, tanpa kolom lama.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class QualityWorkflowServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private QualityWorkflowService $workflows;

    private int $subconId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->workflows = ServiceFactory::qualityWorkflowService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // -------------------------------------------------- §45: alur tersusun

    public function testAWorkflowCanBeCreatedForASubcon(): void
    {
        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Periksa Awal'],
            ['stage_name' => 'Periksa Akhir', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $active = $this->workflows->activeWorkflow($this->subconId);

        $this->assertSame(1, (int) $active['revision']);
        $this->assertCount(2, $active['steps']);
        $this->assertSame('Periksa Awal', $active['steps'][0]['stage_name']);
        $this->assertTrue(db_bool($active['steps'][1]['is_final']));
    }

    /**
     * §45 sepenuhnya: alur boleh punya lebih dari tiga tahap. Yang keempat tidak
     * mendapat `legacy_slot`, dan itu bukan kegagalan — kolom lama memang hanya
     * menampung tiga.
     */
    public function testAFlowMayHaveMoreStagesThanTheLegacyColumnsAllow(): void
    {
        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Tahap 1'],
            ['stage_name' => 'Tahap 2'],
            ['stage_name' => 'Tahap 3'],
            ['stage_name' => 'Tahap 4'],
            ['stage_name' => 'Tahap 5', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $steps = $this->workflows->activeWorkflow($this->subconId)['steps'];

        $this->assertCount(5, $steps);
        $this->assertSame([1, 2, 3], array_map(
            static fn (array $s): int => (int) $s['legacy_slot'],
            array_slice($steps, 0, 3),
        ));
        $this->assertNull($steps[3]['legacy_slot']);
        $this->assertNull($steps[4]['legacy_slot']);
    }

    /** Urutannya disusun ulang dari posisinya, bukan dipercayakan pada pengirim. */
    public function testSequencesAreAssignedFromPositionAndBlanksAreDropped(): void
    {
        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Satu'],
            ['stage_name' => '   '],
            ['stage_name' => 'Dua', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $steps = $this->workflows->activeWorkflow($this->subconId)['steps'];

        $this->assertCount(2, $steps);
        $this->assertSame([1, 2], array_map(static fn (array $s): int => (int) $s['sequence'], $steps));
    }

    // ------------------------------------------------- §90: revisi, bukan sunting

    /**
     * Test terpenting di berkas ini.
     *
     * `checkup_stages.workflow_step_id` menunjuk baris tahap. Menyunting tahap
     * yang ada berarti menulis ulang arti pemeriksaan yang sudah terjadi —
     * Revisi 1 berubah bunyinya karena Revisi 2 dibuat.
     */
    public function testRevisingLeavesTheOldStepRowsUntouched(): void
    {
        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Lama A'],
            ['stage_name' => 'Lama B', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $oldIds = array_map(
            static fn (array $s): int => (int) $s['id'],
            $this->workflows->activeWorkflow($this->subconId)['steps'],
        );

        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Baru A'],
            ['stage_name' => 'Baru B'],
            ['stage_name' => 'Baru C', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $surviving = db_connect()->table('quality_workflow_steps')
            ->whereIn('id', $oldIds)
            ->get()->getResultArray();

        $this->assertCount(2, $surviving, 'Tahap lama dihapus; catatan QC lama kehilangan artinya.');
        $this->assertSame('Lama A', $surviving[0]['stage_name']);
    }

    public function testRevisingDeactivatesThePreviousWorkflowAndBumpsTheRevision(): void
    {
        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Satu', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $first = $this->workflows->activeWorkflow($this->subconId);

        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Satu'],
            ['stage_name' => 'Dua', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $second = $this->workflows->activeWorkflow($this->subconId);

        $this->assertSame(2, (int) $second['revision']);
        $this->assertNotSame((int) $first['id'], (int) $second['id']);

        $old = db_connect()->table('quality_workflows')->where('id', $first['id'])->get()->getFirstRow('array');
        $this->assertSame('inactive', $old['status'], 'Alur lama harus berhenti berlaku, bukan hilang.');
        $this->assertNotNull($old['effective_to']);
    }

    public function testRevisionHistoryKeepsEveryVersionReadable(): void
    {
        $this->workflows->revise($this->subconId, [['stage_name' => 'Satu', 'is_final' => true]], name: 'QWTEST Workflow');
        $this->workflows->revise($this->subconId, [['stage_name' => 'Dua', 'is_final' => true]], name: 'QWTEST Workflow');

        $history = $this->workflows->revisions($this->subconId);

        $this->assertCount(2, $history);
        $this->assertSame(2, (int) $history[0]['revision']);
        $this->assertSame('active', $history[0]['status']);
        $this->assertSame('inactive', $history[1]['status']);
    }

    // ------------------------------------------------------- §51: tahap akhir

    /**
     * Tanpa tahap akhir tidak ada yang menentukan kapan FG boleh masuk
     * persediaan — dan produksi akan mandek di sana tanpa penjelasan.
     */
    public function testAFlowWithoutAFinalStageIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tahap akhir/');

        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Satu'],
            ['stage_name' => 'Dua'],
        ], name: 'QWTEST Workflow');
    }

    public function testTwoFinalStagesAreRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Satu', 'is_final' => true],
            ['stage_name' => 'Dua', 'is_final' => true],
        ], name: 'QWTEST Workflow');
    }

    /**
     * Menandai tahap tengah sebagai akhir membuat FG masuk persediaan sementara
     * pemeriksaan sesudahnya masih berjalan.
     */
    public function testTheFinalStageMustBeTheLastOne(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/harus tahap terakhir/');

        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Satu', 'is_final' => true],
            ['stage_name' => 'Dua'],
        ], name: 'QWTEST Workflow');
    }

    public function testAnEmptyFlowIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->workflows->revise($this->subconId, [], name: 'QWTEST Workflow');
    }

    // ---------------------------------------------------------- daftar layar

    /**
     * Subcon tanpa alur sendiri ditampilkan memakai alur bawaan — dinyatakan apa
     * adanya, bukan dibiarkan kosong seolah tidak punya alur sama sekali.
     */
    public function testOverviewMarksSubconsThatInheritTheDefaultFlow(): void
    {
        $mine = array_values(array_filter(
            $this->workflows->overview(),
            fn (array $row): bool => $row['subcon_id'] === $this->subconId,
        ));

        $this->assertCount(1, $mine);
        $this->assertTrue($mine[0]['inherited'], 'Subcon tanpa alur sendiri harus ditandai mewarisi.');
        $this->assertNotNull($mine[0]['workflow'], 'Alur bawaannya harus ikut ditampilkan.');
    }

    public function testOverviewStopsMarkingAsInheritedOnceTheSubconHasItsOwn(): void
    {
        $this->workflows->revise($this->subconId, [
            ['stage_name' => 'Sendiri', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $mine = array_values(array_filter(
            $this->workflows->overview(),
            fn (array $row): bool => $row['subcon_id'] === $this->subconId,
        ));

        $this->assertFalse($mine[0]['inherited']);
        $this->assertSame('QWTEST Workflow', $mine[0]['workflow']['name']);
    }

    // ------------------------------------------------------------- bantuan

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('subcons')->insert([
            'code' => 'QWTEST-SC', 'name' => 'QWTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type = 'quality_workflow'");
        $db->query("DELETE FROM quality_workflow_steps WHERE quality_workflow_id IN
                        (SELECT id FROM quality_workflows WHERE name = 'QWTEST Workflow')");
        $db->query("DELETE FROM quality_workflows WHERE name = 'QWTEST Workflow'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'QWTEST-%'");
    }
}
