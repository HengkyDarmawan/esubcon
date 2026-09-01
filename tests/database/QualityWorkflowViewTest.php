<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §45, §51, §90.
 *
 * Layar alur QC adalah satu-satunya jalan menyusun alur tanpa menyunting
 * database dengan tangan. Yang diuji di sini bukan tampilannya, melainkan apa
 * yang DINYATAKAN kepada penyusunnya — karena dua hal di layar ini menentukan
 * akibat yang tidak dapat ditarik kembali:
 *
 *   - menyimpan menerbitkan revisi, bukan menyunting yang ada (§90);
 *   - tahap akhir menentukan kapan hasil produksi masuk persediaan (§51).
 *
 * Keduanya dijaga di belakang layar, tetapi penjagaan yang tidak dijelaskan
 * hanya akan terbaca sebagai penolakan yang membingungkan.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class QualityWorkflowViewTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;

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

    public function testEveryStageOfTheActiveFlowIsListed(): void
    {
        ServiceFactory::qualityWorkflowService()->revise($this->subconId, [
            ['stage_name' => 'QWVIEW Awal'],
            ['stage_name' => 'QWVIEW Tengah'],
            ['stage_name' => 'QWVIEW Keempat'],
            ['stage_name' => 'QWVIEW Akhir', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $html = $this->render();

        // Tahap keempat termasuk — justru itu yang tidak dapat ditampilkan
        // layar QC lama, karena ia hanya mengenal tiga kolom.
        foreach (['QWVIEW Awal', 'QWVIEW Tengah', 'QWVIEW Keempat', 'QWVIEW Akhir'] as $stage) {
            $this->assertStringContainsString($stage, $html);
        }
    }

    /** Tahap akhir ditandai, karena akibatnya berbeda dari tahap lain (§51). */
    public function testTheFinalStageIsMarkedAsSuch(): void
    {
        ServiceFactory::qualityWorkflowService()->revise($this->subconId, [
            ['stage_name' => 'QWVIEW Awal'],
            ['stage_name' => 'QWVIEW Akhir', 'is_final' => true],
        ], name: 'QWTEST Workflow');

        $html = $this->render();

        $this->assertStringContainsString('QWVIEW Akhir (akhir)', $html);
        $this->assertStringNotContainsString('QWVIEW Awal (akhir)', $html);
    }

    /**
     * Subcon yang belum punya alur sendiri dinyatakan mewarisi yang bawaan —
     * bukan dibiarkan kosong seolah tidak punya alur sama sekali.
     */
    public function testInheritedFlowsAreStatedPlainly(): void
    {
        $this->assertStringContainsString('memakai alur bawaan', $this->render());
    }

    /** §90: akibat menyimpan dinyatakan sebelum orang menekan tombolnya. */
    public function testTheScreenSaysThatSavingIssuesARevision(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('revisi baru', $html);
        $this->assertStringContainsString('tidak dihapus', $html);
    }

    /** §51: apa arti "tahap akhir" dijelaskan, bukan dibiarkan ditebak. */
    public function testTheMeaningOfTheFinalStageIsExplained(): void
    {
        $this->assertStringContainsString(
            'menentukan kapan hasil produksi masuk',
            $this->render(),
        );
    }

    // ------------------------------------------------------------- bantuan

    private function render(): string
    {
        return view('quality_workflows/_editor', [
            'workflows' => array_values(array_filter(
                ServiceFactory::qualityWorkflowService()->overview(),
                fn (array $row): bool => $row['subcon_id'] === null || $row['subcon_id'] === $this->subconId,
            )),
        ]);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('subcons')->insert([
            'code' => 'QWVIEW-SC', 'name' => 'QWVIEW Subcon', 'created_at' => $now, 'updated_at' => $now,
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
        $db->query("DELETE FROM subcons WHERE code LIKE 'QWVIEW-%'");
    }
}
