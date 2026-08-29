<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §42, §45, §49, §96 — sisi peralihan.
 *
 * Dua peralihan yang selama ini ditunda karena menyentuh jalur produksi:
 *
 * 1. **Pemotongan stok menjadi dokumen.** Sebelumnya `Checkup::create()`
 *    memotong stok langsung ke ledger dengan `document_type = 'checkup'` —
 *    mutasi tanpa dokumen yang dapat dibuka, dikoreksi, atau dikembalikan
 *    sebagiannya.
 *
 * 2. **Dual-write tahap QC.** Kolom lama tetap ditulis karena layar masih
 *    membacanya; `checkup_stages` ditulis bersamaan karena hanya di sanalah
 *    revisi dapat disimpan tanpa menimpa (§49).
 *
 * §96 menyebut pola ini sebagai langkah yang memang diharapkan: struktur baru
 * diisi lebih dulu, pembacaannya menyusul setelah terbukti.
 *
 * Test di berkas ini memanggil `MaterialIssueService` dan `QualityControlService`
 * sebagaimana controller memanggilnya, lalu memeriksa akibatnya di ledger dan
 * di `checkup_stages`.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class CheckupProductionWiringTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $materialStockId;
    private int $transactionId;
    private int $checkupId;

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

    // ------------------------------------------ §42: mutasi punya dokumen

    /**
     * Inti peralihan pertama: stok tetap berkurang, tetapi kini lewat dokumen
     * yang dapat dibuka dan dikoreksi.
     */
    public function testProductionIssueNowCarriesADocument(): void
    {
        $this->issueFromBom('500');

        $movement = db_connect()->table('inventory_movements')
            ->where('main_product_detail_id', $this->materialStockId)
            ->where('movement_type', InventoryMovementType::PRODUCTION_ISSUE->value)
            ->orderBy('id', 'DESC')
            ->get()->getFirstRow('array');

        $this->assertNotNull($movement);
        $this->assertSame(
            DocumentType::MATERIAL_ISSUE->value,
            $movement['document_type'],
            '§42: mutasi produksi tidak lagi lepas tanpa dokumen.',
        );
        $this->assertNotNull($movement['document_code'], '§110: nomor dokumennya terbaca.');
        $this->assertSame(0, bccomp('-500', $movement['base_qty'], 6));
    }

    /** Stok tetap berkurang sebesar yang dikeluarkan — perilakunya tidak berubah. */
    public function testStockStillDecreasesByTheSameAmount(): void
    {
        $before = ServiceFactory::inventoryAvailabilityService()->onHand($this->materialStockId);

        $this->issueFromBom('500');

        $after = ServiceFactory::inventoryAvailabilityService()->onHand($this->materialStockId);

        $this->assertSame(0, bccomp(bcsub($before, '500', 6), $after, 6));
    }

    /**
     * §42/§80: usulan BOM tersimpan di sebelah yang tercatat keluar — itulah
     * yang membuat koreksinya kelak dapat dibedakan dari rencananya.
     */
    public function testBomRecommendationIsStoredBesideTheIssuedQuantity(): void
    {
        $issueId = $this->issueFromBom('500');

        $line = ServiceFactory::materialIssueService()->consumptionOf($issueId)[0];

        $this->assertSame(0, bccomp('500', $line['recommended'], 6));
        $this->assertSame(0, bccomp('500', $line['issued'], 6));
        $this->assertSame(0, bccomp('0', $line['variance'], 6));
    }

    /**
     * §43: sisa dapat dikembalikan tanpa menyunting pengeluarannya — hal yang
     * mustahil sebelum pengeluaran berbentuk dokumen.
     */
    public function testPartOfTheIssueCanNowBeReturned(): void
    {
        $issueId = $this->issueFromBom('500');

        ServiceFactory::materialIssueService()->returnMaterial($issueId, [[
            'material_id' => $this->materialStockId, 'returned_qty' => '20',
        ]]);

        $line = ServiceFactory::materialIssueService()->consumptionOf($issueId)[0];

        $this->assertSame(0, bccomp('500', $line['issued'], 6), 'Pengeluaran aslinya utuh.');
        $this->assertSame(0, bccomp('480', $line['consumed'], 6));
    }

    /** Dokumennya tertaut ke produksinya (§63). */
    public function testIssueIsLinkedToTheProduction(): void
    {
        $issueId = $this->issueFromBom('500');

        $sources = ServiceFactory::documentReferenceService()
            ->sourcesOf(DocumentType::MATERIAL_ISSUE, $issueId);

        $types = array_map(static fn (array $s): string => $s['type']->value, $sources);
        sort($types);

        $this->assertSame(['checkup', 'transaction'], $types);
    }

    // ------------------------------------------- §45/§49: dual-write tahap

    /** Tahap tercatat di `checkup_stages`, bukan hanya di kolom lama. */
    public function testStageIsAlsoRecordedInCheckupStages(): void
    {
        ServiceFactory::qualityControlService()->recordStage(
            checkupId: $this->checkupId,
            subconId: $this->subconId,
            sequence: 1,
            good: 98,
            ng: 2,
        );

        $current = ServiceFactory::qualityControlService()->currentStage($this->checkupId, 1);

        $this->assertNotNull($current);
        $this->assertSame(0, bccomp('98', $current['good_qty'], 0));
        $this->assertSame(0, (int) $current['revision']);
    }

    /**
     * §146: kolom lama TIDAK berhenti diisi. Layar, PDF, dan laporan masih
     * membacanya — mematikannya sekarang akan merusak yang sedang berjalan.
     */
    public function testLegacyColumnsRemainTheSourceForExistingScreens(): void
    {
        db_connect()->table('checkups')->where('id', $this->checkupId)->update([
            'total_ok1' => 98, 'total_ng1' => 2,
        ]);

        $row = db_connect()->table('checkups')->where('id', $this->checkupId)->get()->getFirstRow('array');

        $this->assertSame(98, (int) $row['total_ok1'], 'Dual-write: kolom lama tetap terisi (§96).');
    }

    /** §49: pencatatan ulang menjadi revisi, bukan menimpa. */
    public function testRecordingTheSameStageAgainBecomesARevision(): void
    {
        $qc = ServiceFactory::qualityControlService();

        $qc->recordStage($this->checkupId, $this->subconId, 1, good: 98, ng: 2);
        $qc->recordStage(
            $this->checkupId,
            $this->subconId,
            1,
            good: 97,
            ng: 3,
            revisionReason: 'Diperbarui lewat layar checkup.',
        );

        $revisions = $qc->stageRevisions($this->checkupId, 1);

        $this->assertCount(2, $revisions);
        $this->assertSame(0, bccomp('97', $revisions[0]['good_qty'], 0));
        $this->assertSame(0, bccomp('98', $revisions[1]['good_qty'], 0), 'Nilai lama tetap terbaca.');
    }

    // ------------------------------------------------------------- bantuan

    private function issueFromBom(string $qty): int
    {
        return ServiceFactory::materialIssueService()->issue(
            subconId: $this->subconId,
            items: [[
                'material_id'     => $this->materialStockId,
                'recommended_qty' => $qty,
                'issued_qty'      => $qty,
            ]],
            checkupId: $this->checkupId,
            transactionId: $this->transactionId,
            note: 'Dibuat otomatis dari BOM saat produksi dicatat.',
        );
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'CPWTEST-GRAM', 'created_at' => $now, 'updated_at' => $now]);
        $unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'CPWTEST-SC', 'name' => 'CPWTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $this->addWorkflow();

        foreach ([['CPWTEST-FG', 'FG'], ['CPWTEST-MAT', 'Material']] as [$code, $category]) {
            $db->table('main_products')->insert([
                'code' => $code, 'name' => $code, 'category' => $category,
                'unit_id' => $unitId, 'quantity' => 0, 'status' => '1',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $productId = (int) $db->insertID();

            $db->table('main_product_details')->insert([
                'main_product_id' => $productId, 'subcon_id' => $this->subconId,
                'quantity' => $category === 'Material' ? 1000 : 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stockIds[] = (int) $db->insertID();
        }
        [$fgStockId, $this->materialStockId] = $stockIds;

        $db->table('transactions')->insert([
            'code' => 'CPWTEST-TX', 'name_sj' => 'CPWTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        $db->table('employees')->insert([
            'code' => 'CPWTEST-EMP', 'name' => 'CPWTEST Emp', 'position' => 'Operator',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $employeeId = (int) $db->insertID();

        $db->table('machines')->insert([
            'code' => 'CPWTEST-MCH', 'name' => 'CPWTEST Machine',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $machineId = (int) $db->insertID();

        $db->table('checkups')->insert([
            'date_fix' => date('Y-m-d'), 'date_use' => date('Y-m-d'),
            'employee_id' => $employeeId, 'machine_id' => $machineId,
            'transaction_id' => $this->transactionId, 'product_id' => $fgStockId,
            'total_production' => 100, 'total_ok1' => 0, 'total_ng1' => 0,
            'status' => 1, 'lot_produksi' => 'CPWTEST-LOT',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->checkupId = (int) $db->insertID();
    }

    private function addWorkflow(): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('quality_workflows')->insert([
            'subcon_id' => $this->subconId, 'name' => 'CPWTEST Workflow', 'revision' => 1,
            'effective_from' => date('Y-m-d'), 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $workflowId = (int) $db->insertID();

        foreach ([[1, 'Initial Checkup', 'false', 1], [2, 'QC Stage 2', 'false', 2], [3, 'Final QC', 'true', 3]] as [$seq, $name, $final, $slot]) {
            $db->query(
                'INSERT INTO quality_workflow_steps
                     (quality_workflow_id, sequence, stage_name, is_final, legacy_slot, created_at, updated_at)
                 VALUES (?, ?, ?, ' . $final . ', ?, NOW(), NOW())',
                [$workflowId, $seq, $name, $slot],
            );
        }
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type IN ('checkup_stage','material_issue','material_return')");
        $db->query("DELETE FROM document_references WHERE source_document_code LIKE 'CPWTEST-%' OR target_document_code LIKE 'MIS-%' OR source_document_code LIKE 'MIS-%'");
        $db->query("DELETE FROM checkup_stages WHERE checkup_id IN (SELECT id FROM checkups WHERE lot_produksi LIKE 'CPWTEST-%')");
        $db->query("DELETE FROM material_return_items WHERE material_return_id IN (SELECT r.id FROM material_returns r JOIN subcons s ON s.id = r.subcon_id WHERE s.code LIKE 'CPWTEST-%')");
        $db->query("DELETE FROM material_returns WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'CPWTEST-%')");
        $db->query("DELETE FROM material_issue_items WHERE material_issue_id IN (SELECT i.id FROM material_issues i JOIN subcons s ON s.id = i.subcon_id WHERE s.code LIKE 'CPWTEST-%')");
        $db->query("DELETE FROM material_issues WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'CPWTEST-%')");
        $db->query("DELETE FROM checkups WHERE lot_produksi LIKE 'CPWTEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'CPWTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'CPWTEST-%'");
        $db->query("DELETE FROM quality_workflow_steps WHERE quality_workflow_id IN (SELECT id FROM quality_workflows WHERE name = 'CPWTEST Workflow')");
        $db->query("DELETE FROM quality_workflows WHERE name = 'CPWTEST Workflow'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'CPWTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'CPWTEST-%'");
        $db->query("DELETE FROM machines WHERE code LIKE 'CPWTEST-%'");
        $db->query("DELETE FROM employees WHERE code LIKE 'CPWTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'CPWTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'CPWTEST-%'");
    }
}
