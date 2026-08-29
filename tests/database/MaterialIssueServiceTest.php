<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleException;
use App\Services\MaterialIssueService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §42, §43, §44, §80, §102.
 *
 * Contoh kanonik §43 dijadikan test langsung:
 *
 *     Dikeluarkan  500g
 *     Dikembalikan  20g
 *     Konsumsi     480g
 *
 * dan §44 dijaga secara khusus: konsumsi TIDAK pernah diturunkan dari jumlah
 * barang jadi — barang yang di-reject tetap sudah memakan bahan.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class MaterialIssueServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private MaterialIssueService $issues;

    private int $subconId;
    private int $unitId;
    private int $materialId;
    private int $transactionId;
    private int $checkupId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->issues = ServiceFactory::materialIssueService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // -------------------------------------------------- §42: kejadian, bukan rencana

    /**
     * Inti §42: yang dipotong dari stok adalah jumlah yang BENAR-BENAR
     * dikeluarkan, bukan angka BOM.
     */
    public function testStockIsReducedByWhatWasActuallyIssued(): void
    {
        $this->setOnHand('1000');

        $this->issues->issue($this->subconId, [[
            'material_id'     => $this->materialId,
            'recommended_qty' => '500',   // usulan BOM
            'issued_qty'      => '520',   // yang sebenarnya keluar
            'variance_reason' => 'Tumpah saat penimbangan',
        ]]);

        $this->assertSame(0, bccomp('480', $this->onHand(), 6), 'Stok berkurang 520, bukan 500.');
    }

    /** §80: usulan dan kejadian disimpan berdampingan, supaya selisihnya terlihat. */
    public function testRecommendedAndActualAreBothKept(): void
    {
        $this->setOnHand('1000');

        $issueId = $this->issues->issue($this->subconId, [[
            'material_id'     => $this->materialId,
            'recommended_qty' => '500',
            'issued_qty'      => '520',
            'variance_reason' => 'Tumpah',
        ]]);

        $line = $this->issues->consumptionOf($issueId)[0];

        $this->assertSame(0, bccomp('500', $line['recommended'], 6));
        $this->assertSame(0, bccomp('520', $line['issued'], 6));
        $this->assertSame(0, bccomp('20', $line['variance'], 6), 'Selisih rencana vs kejadian harus terbaca.');
    }

    public function testIssueIsRecordedInTheLedgerWithItsDocument(): void
    {
        $this->setOnHand('1000');
        $issueId = $this->issue('500');

        $movement = db_connect()->table('inventory_movements')
            ->where('document_type', DocumentType::MATERIAL_ISSUE->value)
            ->where('document_id', $issueId)
            ->get()->getFirstRow('array');

        $this->assertNotNull($movement, '§59: mutasi harus dapat ditelusuri ke dokumennya.');
        $this->assertSame(InventoryMovementType::PRODUCTION_ISSUE->value, $movement['movement_type']);
        $this->assertSame(0, bccomp('-500', $movement['base_qty'], 6));
    }

    /** §102: pengeluaran melebihi stok ditolak, bukan dijepit. */
    public function testIssueBeyondStockIsRejected(): void
    {
        $this->setOnHand('100');

        $this->expectException(BusinessRuleException::class);

        $this->issue('150');
    }

    public function testZeroIssueIsRejected(): void
    {
        $this->setOnHand('100');

        $this->expectException(BusinessRuleException::class);

        $this->issue('0');
    }

    // ------------------------------------------------------ §43: pengembalian

    /**
     * Contoh kanonik §43: 500 keluar, 20 kembali, konsumsi 480.
     */
    public function testReturnIsRecordedSeparatelyAndNetsTheConsumption(): void
    {
        $this->setOnHand('1000');
        $issueId = $this->issue('500');

        $this->issues->returnMaterial($issueId, [[
            'material_id'  => $this->materialId,
            'returned_qty' => '20',
        ]]);

        $line = $this->issues->consumptionOf($issueId)[0];

        $this->assertSame(0, bccomp('500', $line['issued'], 6), '§43: kuantitas issue asli tidak boleh disunting.');
        $this->assertSame(0, bccomp('20', $line['returned'], 6));
        $this->assertSame(0, bccomp('480', $line['consumed'], 6));

        // Stok kembali bertambah 20.
        $this->assertSame(0, bccomp('520', $this->onHand(), 6));
    }

    /** §43: pengembalian adalah dokumen tersendiri, tercatat sebagai mutasi sendiri. */
    public function testReturnAppearsAsItsOwnLedgerMovement(): void
    {
        $this->setOnHand('1000');
        $issueId  = $this->issue('500');
        $returnId = $this->issues->returnMaterial($issueId, [[
            'material_id' => $this->materialId, 'returned_qty' => '20',
        ]]);

        $movement = db_connect()->table('inventory_movements')
            ->where('document_type', DocumentType::MATERIAL_RETURN->value)
            ->where('document_id', $returnId)
            ->get()->getFirstRow('array');

        $this->assertNotNull($movement);
        $this->assertSame(InventoryMovementType::PRODUCTION_RETURN->value, $movement['movement_type']);
        $this->assertSame(0, bccomp('20', $movement['base_qty'], 6));
    }

    /** Material tidak dapat bertambah di dalam produksi. */
    public function testReturningMoreThanIssuedIsRejected(): void
    {
        $this->setOnHand('1000');
        $issueId = $this->issue('500');

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/melebihi yang dikeluarkan/');

        $this->issues->returnMaterial($issueId, [[
            'material_id' => $this->materialId, 'returned_qty' => '501',
        ]]);
    }

    /** Pengembalian boleh bertahap, tetapi totalnya tetap dibatasi. */
    public function testPartialReturnsAccumulateAgainstTheIssuedQuantity(): void
    {
        $this->setOnHand('1000');
        $issueId = $this->issue('500');

        $this->issues->returnMaterial($issueId, [['material_id' => $this->materialId, 'returned_qty' => '300']]);
        $this->issues->returnMaterial($issueId, [['material_id' => $this->materialId, 'returned_qty' => '150']]);

        $this->assertSame(0, bccomp('450', $this->issues->consumptionOf($issueId)[0]['returned'], 6));

        $this->expectException(BusinessRuleException::class);

        $this->issues->returnMaterial($issueId, [['material_id' => $this->materialId, 'returned_qty' => '60']]);
    }

    public function testReturningAMaterialThatWasNeverIssuedIsRejected(): void
    {
        $this->setOnHand('1000');
        $issueId = $this->issue('500');

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak ada dalam pengeluaran/');

        $this->issues->returnMaterial($issueId, [[
            'material_id' => $this->otherMaterialId(), 'returned_qty' => '10',
        ]]);
    }

    // -------------------------------------------- §44: bukan dari barang jadi

    /**
     * §44 secara harfiah: produksi 100, barang jadi 90, NG 10. Konsumsi TETAP
     * dari issue dikurangi return — bukan `90 x BOM`. Yang 10 pcs itu tetap
     * sudah memakan bahan.
     */
    public function testConsumptionIgnoresFinishedGoodCount(): void
    {
        $this->setOnHand('1000');
        $issueId = $this->issue('500');

        // Produksi menghasilkan 90 baik dan 10 NG — angka itu tidak boleh
        // memengaruhi konsumsi sama sekali.
        db_connect()->table('checkups')->where('id', $this->checkupId)->update([
            'total_ok3' => 90, 'total_ng3' => 10, 'status' => 3,
        ]);

        $this->assertSame(0, bccomp('500', $this->issues->consumptionOf($issueId)[0]['consumed'], 6));
    }

    // --------------------------------------- penjaga: stok terpotong dua kali

    /**
     * Alur yang berjalan memotong stok otomatis dari BOM saat produksi dibuat.
     * Membuat dokumen pengeluaran untuk produksi yang sama akan memotongnya
     * kedua kalinya — dan kekurangannya baru ketahuan jauh belakangan.
     */
    public function testIssueForAProductionAlreadyAutoDeductedIsRejected(): void
    {
        $this->setOnHand('1000');

        // Tiru pemotongan otomatis yang dilakukan Checkup::create().
        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $this->materialId,
            type: InventoryMovementType::PRODUCTION_ISSUE,
            baseQty: '-500',
            documentType: DocumentType::CHECKUP->value,
            documentId: $this->checkupId,
        );

        $this->assertTrue($this->issues->hasAutomaticBomDeduction($this->checkupId));

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/dua kali/');

        $this->issues->issue($this->subconId, [[
            'material_id' => $this->materialId, 'issued_qty' => '500',
        ]], checkupId: $this->checkupId);
    }

    public function testIssueWithoutCheckupReferenceIsAlwaysAllowed(): void
    {
        $this->setOnHand('1000');

        $issueId = $this->issues->issue($this->subconId, [[
            'material_id' => $this->materialId, 'issued_qty' => '100',
        ]]);

        $this->assertGreaterThan(0, $issueId);
    }

    // -------------------------------------------------------- §63: rantainya

    public function testIssueIsLinkedToItsProduction(): void
    {
        $this->setOnHand('1000');

        $issueId = $this->issues->issue($this->subconId, [[
            'material_id' => $this->materialId, 'issued_qty' => '100',
        ]], checkupId: $this->checkupId, transactionId: $this->transactionId);

        $sources = ServiceFactory::documentReferenceService()
            ->sourcesOf(DocumentType::MATERIAL_ISSUE, $issueId);

        $types = array_map(static fn (array $s): string => $s['type']->value, $sources);
        sort($types);

        $this->assertSame(['checkup', 'transaction'], $types);
    }

    public function testReturnIsLinkedToItsIssue(): void
    {
        $this->setOnHand('1000');
        $issueId  = $this->issue('500');
        $returnId = $this->issues->returnMaterial($issueId, [[
            'material_id' => $this->materialId, 'returned_qty' => '20',
        ]]);

        $sources = ServiceFactory::documentReferenceService()
            ->sourcesOf(DocumentType::MATERIAL_RETURN, $returnId);

        $this->assertCount(1, $sources);
        $this->assertSame(DocumentType::MATERIAL_ISSUE, $sources[0]['type']);
    }

    // ------------------------------------------------------------- bantuan

    private function issue(string $qty): int
    {
        return $this->issues->issue($this->subconId, [[
            'material_id' => $this->materialId,
            'issued_qty'  => $qty,
        ]]);
    }

    private function onHand(): string
    {
        return ServiceFactory::inventoryAvailabilityService()->onHand($this->materialId);
    }

    private function setOnHand(string $qty): void
    {
        db_connect()->table('main_product_details')->where('id', $this->materialId)->update(['quantity' => $qty]);
        db_connect()->table('inventory_movements')->where('main_product_detail_id', $this->materialId)->delete();
        db_connect()->table('inventory_movements')->insert([
            'subcon_id'              => $this->subconId,
            'main_product_id'        => $this->mainProductId,
            'main_product_detail_id' => $this->materialId,
            'movement_type'          => InventoryMovementType::OPENING_BALANCE->value,
            'base_qty'               => $qty,
            'created_at'             => date('Y-m-d H:i:s'),
        ]);
    }

    private function otherMaterialId(): int
    {
        return $this->otherMaterialDetailId;
    }

    private int $mainProductId;
    private int $otherMaterialDetailId;

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'MISTEST-GRAM', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'MISTEST-SC', 'name' => 'MISTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        foreach (['MISTEST-MAT', 'MISTEST-OTH'] as $code) {
            $db->table('main_products')->insert([
                'code' => $code, 'name' => $code, 'category' => 'Material',
                'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $productIds[] = (int) $db->insertID();

            $db->table('main_product_details')->insert([
                'main_product_id' => end($productIds), 'subcon_id' => $this->subconId, 'quantity' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $detailIds[] = (int) $db->insertID();
        }
        $this->mainProductId         = $productIds[0];
        $this->materialId            = $detailIds[0];
        $this->otherMaterialDetailId = $detailIds[1];

        $db->table('transactions')->insert([
            'code' => 'MISTEST-TX', 'name_sj' => 'MISTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        $db->table('employees')->insert([
            'code' => 'MISTEST-EMP', 'name' => 'MISTEST Emp', 'position' => 'Operator',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $employeeId = (int) $db->insertID();

        $db->table('machines')->insert([
            'code' => 'MISTEST-MCH', 'name' => 'MISTEST Machine',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $machineId = (int) $db->insertID();

        $db->table('checkups')->insert([
            'date_fix' => date('Y-m-d'), 'date_use' => date('Y-m-d'),
            'employee_id' => $employeeId, 'machine_id' => $machineId,
            'transaction_id' => $this->transactionId, 'product_id' => $this->materialId,
            'total_production' => 100, 'total_ok1' => 100, 'total_ng1' => 0,
            'status' => 1, 'lot_produksi' => 'MISTEST-LOT',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->checkupId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM document_references WHERE source_document_code LIKE 'MIS-%' OR target_document_code LIKE 'MIS-%' OR source_document_code LIKE 'MRT-%' OR target_document_code LIKE 'MRT-%' OR source_document_code LIKE 'MISTEST-%'");
        $db->query("DELETE FROM audit_logs WHERE entity_type IN ('material_issue','material_return')");
        $db->query("DELETE FROM material_return_items WHERE material_return_id IN (SELECT r.id FROM material_returns r JOIN subcons s ON s.id = r.subcon_id WHERE s.code LIKE 'MISTEST-%')");
        $db->query("DELETE FROM material_returns WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'MISTEST-%')");
        $db->query("DELETE FROM material_issue_items WHERE material_issue_id IN (SELECT i.id FROM material_issues i JOIN subcons s ON s.id = i.subcon_id WHERE s.code LIKE 'MISTEST-%')");
        $db->query("DELETE FROM material_issues WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'MISTEST-%')");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'MISTEST-%')");
        $db->query("DELETE FROM checkups WHERE lot_produksi LIKE 'MISTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'MISTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'MISTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'MISTEST-%'");
        $db->query("DELETE FROM machines WHERE code LIKE 'MISTEST-%'");
        $db->query("DELETE FROM employees WHERE code LIKE 'MISTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'MISTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'MISTEST-%'");
    }
}
