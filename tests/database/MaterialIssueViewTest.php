<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\InventoryMovementType;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §42, §43, §44, §80, §93, §112, §117.
 *
 * Port 14 membangun `MaterialIssueService` lengkap dengan penjagaannya, tetapi
 * satu-satunya pemanggilnya adalah pemotongan otomatis dari BOM. Akibatnya
 * `issued_qty` SELALU sama dengan usulannya, selisihnya selalu nol, dan analisis
 * pemakaian material (§44, §93) tidak pernah punya bahan.
 *
 * Berkas ini menguji dua layar yang menutup jarak itu:
 *
 *   - layar pencatatan, yang memisahkan usulan dari kejadian (§117) dan
 *     menampilkan stok yang benar-benar ada sebelum apa pun disimpan (§112);
 *   - layar konsumsi, yang memisahkan dikeluarkan / dikembalikan / terpakai —
 *     dan tidak menurunkan yang terakhir dari jumlah barang jadi (§44).
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class MaterialIssueViewTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $fgProductId;
    private int $materialProductId;
    private int $materialStockId;
    private int $unitId;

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

    // ------------------------------------------------ §80/§117: usulan BOM

    /**
     * Usulan disusun dari BOM dikalikan jumlah produksi, dan ia SARAN — bukan
     * angka yang langsung dipotong dari stok.
     */
    public function testTheFormOffersTheBomSuggestionWithoutTouchingStock(): void
    {
        $before = $this->stock();

        $html = $this->renderForm('10');

        $this->assertStringContainsString('MITEST-MAT', $html);
        $this->assertStringContainsString('25', $html, 'Usulan 2,5 x 10 = 25 harus terbaca.');
        $this->assertSame(0, bccomp($before, $this->stock(), 6), 'Memuat usulan tidak boleh menyentuh stok.');
    }

    /**
     * Inti §117: dua kolom yang berbeda. Selama keduanya disamakan di muka,
     * selisihnya tidak pernah lahir.
     */
    public function testTheFormSeparatesTheSuggestionFromWhatIsActuallyIssued(): void
    {
        $html = $this->renderForm('10');

        $this->assertStringContainsString('name="recommended_qty[' . $this->materialStockId . ']"', $html);
        $this->assertStringContainsString('name="issued_qty[' . $this->materialStockId . ']"', $html);
        $this->assertStringContainsString('name="variance_reason[' . $this->materialStockId . ']"', $html);
    }

    /**
     * §112: kekurangan terlihat SEBELUM disimpan, bukan sebagai penolakan
     * setelahnya.
     */
    public function testAShortageIsVisibleBeforeAnythingIsSaved(): void
    {
        // Usulan 2,5 x 100 = 250, sementara stoknya hanya 100.
        $html = $this->renderForm('100');

        $this->assertStringContainsString('badge-danger', $html, 'Stok yang tidak mencukupi harus ditandai.');
    }

    public function testTheFormExplainsThatLeftoversAreReturnedNotEdited(): void
    {
        $html = $this->renderForm('10');

        $this->assertStringContainsString('pengembalian', $html);
        $this->assertStringContainsString('sempat keluar', $html);
    }

    // ------------------------------------------------ §44: konsumsi & selisih

    /**
     * Test terpenting di berkas ini: selisih antara rencana dan kejadian
     * benar-benar terbaca. Sebelum ada layar ini, ia selalu nol.
     */
    public function testTheVarianceBetweenPlanAndRealityIsShown(): void
    {
        // Usulan 25, yang benar-benar keluar 30.
        $issueId = $this->issue(recommended: '25', issued: '30');

        $html = $this->renderConsumption($issueId);

        $this->assertStringContainsString('+5', $html, 'Kelebihan pemakaian harus terbaca sebagai selisih.');
    }

    public function testConsumptionIsIssuedMinusReturned(): void
    {
        $issueId = $this->issue(recommended: '25', issued: '30');

        ServiceFactory::materialIssueService()->returnMaterial($issueId, [
            ['material_id' => $this->materialStockId, 'returned_qty' => '4'],
        ]);

        $lines = ServiceFactory::materialIssueService()->consumptionOf($issueId);

        $this->assertSame(0, bccomp('30', $lines[0]['issued'], 6));
        $this->assertSame(0, bccomp('4', $lines[0]['returned'], 6));
        $this->assertSame(0, bccomp('26', $lines[0]['consumed'], 6));
    }

    /**
     * §44 menegaskannya secara khusus: pemakaian TIDAK diturunkan dari jumlah
     * barang jadi. Barang yang ditolak QC tetap sudah memakan bahan, dan
     * menghitungnya dari hasil akan membuat pemakaian tampak paling hemat
     * justru ketika produksinya paling banyak gagal.
     */
    public function testTheScreenStatesThatConsumptionIsNotDerivedFromOutput(): void
    {
        $issueId = $this->issue(recommended: '25', issued: '25');

        $html = $this->renderConsumption($issueId);

        $this->assertStringContainsString('bukan diturunkan dari jumlah barang jadi', $html);
    }

    /** Selisih yang tidak diketahui ditulis "-", bukan 0 (§149). */
    public function testAnUnknownVarianceIsNotShownAsZero(): void
    {
        $issueId = ServiceFactory::materialIssueService()->issue(
            subconId: $this->subconId,
            items: [['material_id' => $this->materialStockId, 'issued_qty' => '12']],
        );

        $lines = ServiceFactory::materialIssueService()->consumptionOf($issueId);

        $this->assertNull($lines[0]['recommended'], 'Usulan yang tidak dicatat tidak boleh menjadi nol.');
        $this->assertNull($lines[0]['variance']);
    }

    // ----------------------------------------------- §117: konfirmasi operator

    /**
     * Inti §117. Dokumen otomatis memuat angka RENCANA, dan dari datanya sendiri
     * tidak ada cara membedakan "kebetulan sama dengan BOM" dari "belum ada yang
     * melihatnya" — kecuali keadaan itu disimpan.
     */
    public function testAnAutomaticIssueStartsUnconfirmed(): void
    {
        $issueId = $this->autoIssue();

        $row = db_connect()->table('material_issues')->where('id', $issueId)->get()->getFirstRow('array');

        $this->assertTrue(db_bool($row['is_auto']));
        $this->assertNull($row['confirmed_at'], 'Angka dari BOM belum diperiksa siapa pun.');
    }

    /**
     * Dokumen yang dicatat operator sudah merupakan pernyataannya sendiri —
     * meminta ia mengonfirmasi apa yang baru saja diketiknya hanya ritual.
     */
    public function testAManuallyRecordedIssueIsConfirmedAtOnce(): void
    {
        $issueId = $this->issue(recommended: '25', issued: '30');

        $row = db_connect()->table('material_issues')->where('id', $issueId)->get()->getFirstRow('array');

        $this->assertFalse(db_bool($row['is_auto']));
        $this->assertNotNull($row['confirmed_at']);
    }

    public function testUnconfirmedIssuesAreListedForReview(): void
    {
        $this->autoIssue();
        $this->issue(recommended: '25', issued: '25');

        $awaiting = ServiceFactory::materialIssueService()->awaitingConfirmation($this->subconId);

        $this->assertCount(1, $awaiting, 'Hanya yang otomatis yang menunggu diperiksa.');
    }

    public function testConfirmingRecordsWhoSaidSoAndClearsTheQueue(): void
    {
        $issueId = $this->autoIssue();

        ServiceFactory::materialIssueService()->confirmIssue($issueId, note: 'Sudah dicek di gudang', actorId: 1);

        $row = db_connect()->table('material_issues')->where('id', $issueId)->get()->getFirstRow('array');

        $this->assertNotNull($row['confirmed_at']);
        $this->assertSame(1, (int) $row['confirmed_by']);
        $this->assertSame([], ServiceFactory::materialIssueService()->awaitingConfirmation($this->subconId));
    }

    /**
     * Konfirmasi TIDAK mengubah angkanya, dan tidak menyentuh stok. §43
     * menetapkan koreksi berupa dokumen tersendiri; menyunting akan menghapus
     * fakta bahwa material sempat keluar sebanyak itu.
     */
    public function testConfirmingChangesNeitherTheQuantityNorTheStock(): void
    {
        $issueId = $this->autoIssue();

        $qtyBefore   = ServiceFactory::materialIssueService()->consumptionOf($issueId)[0]['issued'];
        $stockBefore = $this->stock();

        ServiceFactory::materialIssueService()->confirmIssue($issueId);

        $this->assertSame(
            0,
            bccomp($qtyBefore, ServiceFactory::materialIssueService()->consumptionOf($issueId)[0]['issued'], 6),
        );
        $this->assertSame(0, bccomp($stockBefore, $this->stock(), 6));
    }

    public function testConfirmingTwiceIsRejectedAndSaysWhatToDoInstead(): void
    {
        $issueId = $this->autoIssue();
        ServiceFactory::materialIssueService()->confirmIssue($issueId);

        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak disunting/');

        ServiceFactory::materialIssueService()->confirmIssue($issueId);
    }

    /** Layar menyatakan keadaannya, bukan menyembunyikannya di kolom database. */
    public function testTheScreenSaysWhenTheNumbersAreStillOnlyThePlan(): void
    {
        $issueId = $this->autoIssue();

        $html = $this->renderView($issueId);

        $this->assertStringContainsString('Belum dikonfirmasi', $html);
        $this->assertStringContainsString('masih <strong>rencana</strong>', $html);
        $this->assertStringContainsString('tidak disunting', $html);
    }

    // ------------------------------------------------------ §42: stok bergerak

    /** Yang dipotong dari stok adalah yang DIKELUARKAN, bukan yang diusulkan. */
    public function testStockFallsByWhatWasIssuedNotByWhatWasSuggested(): void
    {
        $before = $this->stock();

        $this->issue(recommended: '25', issued: '30');

        $this->assertSame(0, bccomp(bcsub($before, '30', 6), $this->stock(), 6));
    }

    /** §43: pengembalian mengembalikan stoknya, sebagai dokumen tersendiri. */
    public function testReturningLeftoverPutsTheStockBack(): void
    {
        $issueId = $this->issue(recommended: '25', issued: '30');
        $after   = $this->stock();

        ServiceFactory::materialIssueService()->returnMaterial($issueId, [
            ['material_id' => $this->materialStockId, 'returned_qty' => '4'],
        ]);

        $this->assertSame(0, bccomp(bcadd($after, '4', 6), $this->stock(), 6));
    }

    // ------------------------------------------------------------- bantuan

    private function renderForm(string $productionQty): string
    {
        return view('material_issues/_form', [
            'subconId'       => $this->subconId,
            'transactions'   => [],
            'recommendation' => ServiceFactory::materialIssueService()->recommend(
                subconId: $this->subconId,
                mainProductId: $this->fgProductId,
                productionQty: $productionQty,
            ),
        ]);
    }

    private function renderConsumption(int $issueId): string
    {
        return view('material_issues/_consumption', [
            'issue'       => ['id' => $issueId],
            'consumption' => ServiceFactory::materialIssueService()->consumptionOf($issueId),
        ]);
    }

    /**
     * Dokumen yang terbit otomatis dari BOM — persis yang dilakukan
     * `Checkup::create()` saat produksi dicatat.
     */
    private function autoIssue(): int
    {
        return ServiceFactory::materialIssueService()->issue(
            subconId: $this->subconId,
            items: [[
                'material_id'     => $this->materialStockId,
                'recommended_qty' => '25',
                'issued_qty'      => '25',
            ]],
            note: 'Dibuat otomatis dari BOM saat produksi dicatat.',
            isAuto: true,
        );
    }

    private function renderView(int $issueId): string
    {
        $issue = db_connect()->table('material_issues mi')
            ->select('mi.*, s.name AS subcon_name')
            ->join('subcons s', 's.id = mi.subcon_id', 'left')
            ->where('mi.id', $issueId)
            ->get()->getFirstRow('array');

        // Halaman penuhnya meng-`extend` layout dashboard, jadi yang dirender
        // adalah bagian yang memuat pernyataannya.
        return view('material_issues/_status', ['issue' => $issue]);
    }

    private function issue(string $recommended, string $issued): int
    {
        return ServiceFactory::materialIssueService()->issue(
            subconId: $this->subconId,
            items: [[
                'material_id'     => $this->materialStockId,
                'recommended_qty' => $recommended,
                'issued_qty'      => $issued,
                'variance_reason' => 'Bahan tambahan untuk penyesuaian pola',
            ]],
        );
    }

    private function stock(): string
    {
        return ServiceFactory::inventoryAvailabilityService()->onHand($this->materialStockId);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'MITEST-KG', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'MITEST-SC', 'name' => 'MITEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'MITEST-FG', 'name' => 'MITEST FG', 'category' => 'FG',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->fgProductId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'MITEST-MAT', 'name' => 'MITEST Material', 'category' => 'Material',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->materialProductId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $this->materialProductId, 'subcon_id' => $this->subconId,
            'quantity' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->materialStockId = (int) $db->insertID();

        // BOM: 2,5 kg material per satu unit FG.
        $db->table('main_boms')->insert([
            'main_product_id' => $this->fgProductId, 'subcon_id' => $this->subconId,
            'code' => 'MITEST-BOM', 'status' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $bomId = (int) $db->insertID();

        $db->table('main_bom_details')->insert([
            'main_bom_id' => $bomId, 'main_product_id' => $this->materialProductId,
            'name' => 'MITEST Material', 'quantity' => '2.5', 'unit_id' => $this->unitId,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $this->materialStockId,
            type: InventoryMovementType::OPENING_BALANCE,
            baseQty: '100',
        );
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type IN ('material_issue','material_return')");
        $db->query("DELETE FROM document_references WHERE source_document_type = 'material_issue'
                       OR target_document_type = 'material_issue'
                       OR target_document_type = 'material_return'");
        $db->query("DELETE FROM material_return_items WHERE material_id IN
                        (SELECT id FROM main_product_details WHERE main_product_id IN
                            (SELECT id FROM main_products WHERE code LIKE 'MITEST-%'))");
        $db->query("DELETE FROM material_returns WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'MITEST-%')");
        $db->query("DELETE FROM material_issue_items WHERE material_id IN
                        (SELECT id FROM main_product_details WHERE main_product_id IN
                            (SELECT id FROM main_products WHERE code LIKE 'MITEST-%'))");
        $db->query("DELETE FROM material_issues WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'MITEST-%')");
        $db->query("DELETE FROM main_bom_details WHERE main_bom_id IN
                        (SELECT id FROM main_boms WHERE code LIKE 'MITEST-%')");
        $db->query("DELETE FROM main_boms WHERE code LIKE 'MITEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'MITEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'MITEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'MITEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'MITEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'MITEST-%'");
    }
}
