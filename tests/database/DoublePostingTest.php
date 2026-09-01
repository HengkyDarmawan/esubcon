<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Enums\StockCondition;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §72, §85, §102 — port 35.
 *
 * §102 menyebut invariannya harfiah: **"Material receipt cannot be posted
 * twice."** Sampai port ini satu-satunya penjaga adalah sebuah `if` yang dibaca
 * SEBELUM transaksi dibuka, tanpa kunci baris dan tanpa constraint. Dua
 * permintaan bersamaan sama-sama lolos dan sama-sama memposting.
 *
 * Berkas ini mengunci dua sisi yang sama pentingnya:
 *
 *   1. yang **tidak boleh** terjadi dua kali, memang ditolak;
 *   2. yang **memang berulang secara sah** tetap diterima.
 *
 * Nomor 2 bukan pelengkap. Godaan port ini adalah memasang unique index pada
 * seluruh ledger, dan itu akan mematahkan revisi QC (§49) serta pengeluaran
 * material (§42) — keduanya memposting beberapa baris untuk satu dokumen,
 * secara sengaja. Test di bawah menjaga agar keunikannya tidak pernah dilebarkan
 * sampai ke sana.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class DoublePostingTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $productId;
    private int $detailId;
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

    // ------------------------------------------------- yang harus sekali saja

    /**
     * Inti §102: baris penerimaan yang sama tidak dapat masuk dua kali.
     *
     * Dijaga database, bukan controller — §85 memintanya begitu justru karena
     * invarian yang hanya dijaga kode akan bocor lewat jalur yang belum terjaga.
     */
    public function testTheSameReceiptLineCannotBePostedTwice(): void
    {
        $this->insertMovement(InventoryMovementType::MATERIAL_RECEIPT, '10', documentItemId: 77);

        $this->expectException(DatabaseException::class);
        $this->insertMovement(InventoryMovementType::MATERIAL_RECEIPT, '10', documentItemId: 77);
    }

    /** Sisi lawannya — gudang IRC berkurang — juga sekali saja (§34). */
    public function testTheMatchingWarehouseDeductionCannotBePostedTwice(): void
    {
        $this->insertMovement(InventoryMovementType::MATERIAL_DELIVERY_OUT, '-10', documentItemId: 77);

        $this->expectException(DatabaseException::class);
        $this->insertMovement(InventoryMovementType::MATERIAL_DELIVERY_OUT, '-10', documentItemId: 77);
    }

    public function testFinishedGoodReceiptAtIrcCannotBePostedTwice(): void
    {
        $this->insertMovement(
            InventoryMovementType::FG_RECEIPT_IRC,
            '5',
            documentType: DocumentType::DELIVERY_PRODUCT->value,
            documentItemId: 91,
        );

        $this->expectException(DatabaseException::class);
        $this->insertMovement(
            InventoryMovementType::FG_RECEIPT_IRC,
            '5',
            documentType: DocumentType::DELIVERY_PRODUCT->value,
            documentItemId: 91,
        );
    }

    // ------------------------------------------- yang memang berulang, sah

    /**
     * §58 + port 32: satu baris penerimaan memposting DUA mutasi — yang baik dan
     * yang masuk karantina. Kunci uniknya memuat `stock_condition` justru karena
     * ini; tanpa itu, penerimaan material bercacat akan ditolak database.
     */
    public function testTheGoodAndQuarantineHalvesOfOneReceiptBothFit(): void
    {
        $this->insertMovement(InventoryMovementType::MATERIAL_RECEIPT, '85', documentItemId: 77);
        $this->insertMovement(
            InventoryMovementType::MATERIAL_RECEIPT,
            '15',
            documentItemId: 77,
            condition: StockCondition::QUARANTINE,
        );

        $this->assertSame(2, $this->countMovements(), 'Pembagian baik/karantina (§58) ikut tertolak.');
    }

    /**
     * §49: revisi QC memposting SELISIH terhadap yang sudah masuk, sehingga
     * checkup yang sama menghasilkan baris `FG_PRODUCTION` kedua.
     *
     * Hari ini baris-baris ini lolos karena `document_item_id`-nya NULL, dan
     * PostgreSQL menganggap NULL selalu berbeda. Itu sebabnya cakupan index
     * dibatasi lewat daftar JENIS mutasi, bukan menggantungkan diri pada
     * kebetulan NULL: begitu jalur ini mulai mengisi `document_item_id` demi
     * §63, keunikan yang terlalu lebar akan mulai menolak revisi yang sah.
     */
    public function testAQcRevisionMayPostASecondDeltaForTheSameCheckup(): void
    {
        $this->insertMovement(InventoryMovementType::FG_PRODUCTION, '98', documentType: 'checkup');
        $this->insertMovement(InventoryMovementType::REVERSAL, '-1', documentType: 'checkup');

        $this->assertSame(2, $this->countMovements(), 'Revisi QC (§49) tertolak oleh keunikan yang terlalu lebar.');
    }

    /**
     * §42: satu dokumen pengeluaran memposting satu baris per item, semuanya
     * tanpa `document_item_id`. Baris-baris itu hanya berbeda pada produknya.
     */
    public function testOneMaterialIssueMayPostSeveralLinesWithoutItemIds(): void
    {
        $this->insertMovement(InventoryMovementType::PRODUCTION_ISSUE, '-3', documentType: 'material_issue');
        $this->insertMovement(InventoryMovementType::PRODUCTION_ISSUE, '-4', documentType: 'material_issue');

        $this->assertSame(2, $this->countMovements(), 'Pengeluaran material (§42) tertolak.');
    }

    /**
     * Yang benar-benar menjaga revisi QC: cakupan index dibatasi lewat DAFTAR
     * JENIS mutasi, bukan lewat `document_item_id` yang kebetulan NULL.
     *
     * Test ini memposting delta QC **dengan** `document_item_id` terisi — hal
     * yang wajar dilakukan kelak demi §63 — dan ia tetap harus diterima. Kalau
     * ia mulai gagal, cakupannya sudah terlanjur dilebarkan sampai ke jalur
     * yang memang berulang.
     */
    public function testQcDeltasStayOutsideTheIndexEvenWithAnItemId(): void
    {
        $this->insertMovement(InventoryMovementType::FG_PRODUCTION, '98', documentType: 'checkup', documentItemId: 55);
        $this->insertMovement(InventoryMovementType::FG_PRODUCTION, '2', documentType: 'checkup', documentItemId: 55);

        $this->assertSame(2, $this->countMovements(), 'Cakupan index melebar sampai ke delta QC (§49).');
    }

    // ------------------------------------------------------ perebutan dokumen

    /**
     * Perebutan status: yang pertama berhasil, yang kedua ditolak.
     *
     * Inilah yang membuat penerimaan ganda mustahil, bukan sekadar tidak
     * disukai — dan ia bekerja untuk seluruh baris dokumen sekaligus, termasuk
     * baris yang tidak tercakup index parsial.
     */
    public function testOnlyTheFirstClaimOnADocumentSucceeds(): void
    {
        $deliveryId = $this->insertDeliveryMaterial('DPTEST-DLV-1');
        $finality   = ServiceFactory::documentFinalityService();

        $finality->claimFinal(DocumentType::DELIVERY_MATERIAL, $deliveryId, 'confirm');

        $row = db_connect()->table('delivery_materials')->where('id', $deliveryId)->get()->getFirstRow('array');
        $this->assertSame('confirm', $row['status']);

        $this->expectException(BusinessRuleException::class);
        $finality->claimFinal(DocumentType::DELIVERY_MATERIAL, $deliveryId, 'confirm');
    }

    /** Pesannya menyebut kejadian bisnisnya, bukan kegagalan teknis (§107). */
    public function testTheSecondClaimExplainsWhatHappened(): void
    {
        $deliveryId = $this->insertDeliveryMaterial('DPTEST-DLV-2');
        $finality   = ServiceFactory::documentFinalityService();
        $finality->claimFinal(DocumentType::DELIVERY_MATERIAL, $deliveryId, 'confirm');

        try {
            $finality->claimFinal(DocumentType::DELIVERY_MATERIAL, $deliveryId, 'confirm');
            $this->fail('Perebutan kedua seharusnya gagal.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('sudah', $e->getMessage());
            $this->assertStringContainsString('DPTEST-DLV-2', $e->getMessage());
        }
    }

    public function testClaimingADocumentThatIsNotThereSaysSo(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak ditemukan/');

        ServiceFactory::documentFinalityService()
            ->claimFinal(DocumentType::DELIVERY_MATERIAL, 99999999, 'confirm');
    }

    /**
     * Menyetel keadaan yang tidak diakui final akan membuat dokumen dapat
     * direbut berkali-kali — kekeliruan pemrogram yang harus berisik.
     */
    public function testClaimingIntoANonFinalStateIsRefused(): void
    {
        $deliveryId = $this->insertDeliveryMaterial('DPTEST-DLV-3');

        $this->expectException(BusinessRuleException::class);
        ServiceFactory::documentFinalityService()
            ->claimFinal(DocumentType::DELIVERY_MATERIAL, $deliveryId, 'pending');
    }

    /** Kolom pendamping disetel dalam pernyataan yang SAMA, bukan sesudahnya. */
    public function testExtraColumnsAreSetInTheSameStatement(): void
    {
        $deliveryId = $this->insertDeliveryMaterial('DPTEST-DLV-4');

        ServiceFactory::documentFinalityService()->claimFinal(
            type: DocumentType::DELIVERY_MATERIAL,
            id: $deliveryId,
            finalState: 'confirm',
            extra: ['date' => '2026-08-30'],
        );

        $row = db_connect()->table('delivery_materials')->where('id', $deliveryId)->get()->getFirstRow('array');
        $this->assertSame('confirm', $row['status']);
        $this->assertStringStartsWith('2026-08-30', (string) $row['date']);
    }

    // --------------------------------------------------- nomor dokumen unik

    /** §62: nomor dokumen unik, dijaga database dan bukan hanya generator. */
    public function testDuplicateDeliveryCodeIsRejectedByTheDatabase(): void
    {
        $this->insertDeliveryMaterial('DPTEST-DUP');

        $this->expectException(DatabaseException::class);
        $this->insertDeliveryMaterial('DPTEST-DUP');
    }

    // ------------------------------------------------------------- fixtures

    private function insertMovement(
        InventoryMovementType $type,
        string $qty,
        string $documentType = 'delivery_material',
        int $documentId = 4242,
        ?int $documentItemId = null,
        StockCondition $condition = StockCondition::GOOD,
    ): void {
        db_connect()->table('inventory_movements')->insert([
            'subcon_id'              => $this->subconId,
            'main_product_id'        => $this->productId,
            'main_product_detail_id' => $this->detailId,
            'movement_type'          => $type->value,
            'base_qty'               => $qty,
            'base_unit_id'           => $this->unitId,
            'stock_condition'        => $condition->value,
            'document_type'          => $documentType,
            'document_id'            => $documentId,
            'document_item_id'       => $documentItemId,
            'created_at'             => date('Y-m-d H:i:s'),
        ]);
    }

    private function countMovements(): int
    {
        return db_connect()->table('inventory_movements')
            ->where('main_product_id', $this->productId)
            ->countAllResults();
    }

    private function insertDeliveryMaterial(string $code): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_materials')->insert([
            'code'       => $code,
            'date'       => '2026-08-01',
            'status'     => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $db->insertID();
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'DPTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'DPTEST-SC', 'name' => 'DPTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code'       => 'DPTEST-FG',
            'name'       => 'Double Posting Test FG',
            'category'   => 'Product',
            'unit_id'    => $this->unitId,
            'quantity'   => 0,
            'status'     => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $this->productId,
            'subcon_id'       => $this->subconId,
            'quantity'        => 0,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $this->detailId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'DPTEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'DPTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'DPTEST-%'");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'DPTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'DPTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'DPTEST-%'");
    }
}
