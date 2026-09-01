<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleException;
use App\Services\InventoryService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §59, §60, §61, §72, §87, §102, §123 — temuan audit C-08.
 *
 * Yang dikunci di sini bukan sekadar "stok bertambah dengan benar", melainkan
 * tiga hal yang dulu tidak dapat dijamin sama sekali:
 *
 *   - setiap perubahan stok meninggalkan jejak yang dapat dibaca;
 *   - proyeksi dan ledger tidak pernah berpisah;
 *   - kekurangan stok DITOLAK, bukan dijepit menjadi nol.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class InventoryServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private InventoryService $inventory;

    private int $subconId;
    private int $otherSubconId;
    private int $productId;
    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->inventory = ServiceFactory::inventoryService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------------ §59: ada jejaknya

    public function testPostCreatesMovementAndUpdatesProjection(): void
    {
        $movementId = $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::MATERIAL_RECEIPT,
            baseQty: '1000',
            documentType: 'delivery_material',
            documentId: 42,
            documentCode: 'DLVMT000042',
        );

        $this->assertGreaterThan(0, $movementId);
        $this->assertSame(0, bccomp('1000', $this->inventory->balance($this->subconId, $this->productId), 6));
        $this->assertSame(0, bccomp('1000', $this->inventory->ledgerBalance($this->subconId, $this->productId), 6));

        $row = db_connect()->table('inventory_movements')->where('id', $movementId)->get()->getFirstRow('array');
        $this->assertSame('MATERIAL_RECEIPT', $row['movement_type']);
        $this->assertSame('delivery_material', $row['document_type'], 'Mutasi tanpa rujukan dokumen tidak dapat ditelusuri (§63).');
        $this->assertSame('DLVMT000042', $row['document_code']);
        $this->assertSame($this->unitId, (int) $row['base_unit_id']);
    }

    public function testProjectionAndLedgerStayEqualAcrossManyMovements(): void
    {
        $this->receive('1000');
        $this->issue('-250');
        $this->receive('75');
        $this->issue('-125');

        $this->assertSame(0, bccomp('700', $this->inventory->balance($this->subconId, $this->productId), 6));
        $this->assertSame(
            $this->inventory->balance($this->subconId, $this->productId),
            $this->inventory->ledgerBalance($this->subconId, $this->productId),
            'Proyeksi dan ledger berpisah — persis keadaan yang C-08 larang.',
        );
        $this->assertSame([], $this->inventory->reconcile());
    }

    /**
     * §13: stok material sering pecahan (gram, meter). Float akan menggeser
     * hasilnya sedikit demi sedikit sampai rekonsiliasi gagal.
     */
    public function testFractionalQuantitiesReconcileExactly(): void
    {
        foreach (['0.1', '0.2', '0.3', '0.4', '0.5', '0.6', '0.7'] as $qty) {
            $this->receive($qty);
        }

        $this->assertSame(0, bccomp('2.8', $this->inventory->balance($this->subconId, $this->productId), 6));
        $this->assertSame([], $this->inventory->reconcile());
    }

    // ------------------------------------------- §60, §102: tidak dijepit

    /**
     * Inilah inti C-08. Kode lama menulis `max($qty + $delta, 0)`, sehingga
     * kekurangan stok menguap dan angka di layar tetap terlihat wajar.
     */
    public function testInsufficientStockIsRejectedInsteadOfClampedToZero(): void
    {
        $this->receive('100');

        try {
            $this->issue('-150');
            $this->fail('Pengeluaran melebihi stok seharusnya ditolak, bukan dijepit menjadi 0.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('tidak mencukupi', $e->getMessage());
        }

        // Stok harus utuh: penolakan tidak boleh menyisakan perubahan separuh.
        $this->assertSame(0, bccomp('100', $this->inventory->balance($this->subconId, $this->productId), 6));
        $this->assertSame([], $this->inventory->reconcile());
    }

    /**
     * §60: selisih stock opname memang boleh membuat saldo turun tajam, tetapi
     * harus dinyatakan sebagai penyesuaian — bukan lewat jalur biasa.
     */
    public function testAdjustmentMayGoNegativeWhenExplicitlyAllowed(): void
    {
        $this->receive('100');

        $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::STOCK_ADJUSTMENT,
            baseQty: '-120',
            note: 'Hasil stock opname',
            allowNegativeBalance: true,
        );

        $this->assertSame(0, bccomp('-20', $this->inventory->balance($this->subconId, $this->productId), 6));
        $this->assertSame([], $this->inventory->reconcile());
    }

    // ----------------------------------------------- penjaga arah & nol

    /**
     * Tanda yang tertukar menggerakkan stok ke arah yang salah tanpa ada yang
     * menyadarinya — kesalahan yang paling mahal untuk ditemukan belakangan.
     */
    public function testWrongDirectionIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::MATERIAL_RECEIPT,
            baseQty: '-50',
        );
    }

    public function testZeroMovementIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::STOCK_ADJUSTMENT,
            baseQty: '0',
        );
    }

    /** §66: pembatalan boleh dua arah, karena bergantung apa yang dibatalkan. */
    public function testReversalMayGoEitherDirection(): void
    {
        $this->receive('100');

        $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::REVERSAL,
            baseQty: '-40',
            note: 'Surat jalan dibatalkan',
        );
        $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::REVERSAL,
            baseQty: '15',
            note: 'Selisih dikembalikan',
        );

        $this->assertSame(0, bccomp('75', $this->inventory->balance($this->subconId, $this->productId), 6));
    }

    // ------------------------------------------------------ §5: per subcon

    /**
     * §5 dan §59: stok milik dua subcon tidak boleh tercampur dalam satu
     * penjumlahan, sekalipun produknya sama.
     */
    public function testStockIsScopedPerSubcon(): void
    {
        $this->receive('1000');

        $this->inventory->post(
            subconId: $this->otherSubconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::MATERIAL_RECEIPT,
            baseQty: '25',
        );

        $this->assertSame(0, bccomp('1000', $this->inventory->balance($this->subconId, $this->productId), 6));
        $this->assertSame(0, bccomp('25', $this->inventory->balance($this->otherSubconId, $this->productId), 6));
    }

    public function testResolveDetailIdCreatesRowOnceAndReusesIt(): void
    {
        $first  = $this->inventory->resolveDetailId($this->subconId, $this->productId);
        $second = $this->inventory->resolveDetailId($this->subconId, $this->productId);

        $this->assertSame($first, $second, 'Baris stok terduplikasi akan memecah saldo satu produk menjadi dua.');
    }

    // ------------------------------------------------------------ §61: riwayat

    public function testHistoryCarriesRunningBalance(): void
    {
        $this->receive('1000');
        $this->issue('-250');
        $this->receive('50');

        $history = $this->inventory->history($this->subconId, $this->productId);

        $this->assertCount(3, $history);
        $this->assertSame(0, bccomp('1000', $history[0]['balance'], 6));
        $this->assertSame(0, bccomp('750', $history[1]['balance'], 6));
        $this->assertSame(0, bccomp('800', $history[2]['balance'], 6));
        $this->assertSame('Penerimaan Material', $history[0]['type_label']);
    }

    // -------------------------------------------------------- §87: rekonsiliasi

    /**
     * Kalau ada jalur yang masih mengubah stok tanpa lewat service ini,
     * rekonsiliasi harus MENEMUKANNYA — itu satu-satunya alasan ia ada.
     */
    public function testReconcileDetectsStockChangedOutsideTheLedger(): void
    {
        $this->receive('1000');
        $detailId = $this->inventory->resolveDetailId($this->subconId, $this->productId);

        // Persis pola lama: menimpa saldo langsung, tanpa mutasi.
        db_connect()->table('main_product_details')->where('id', $detailId)->update(['quantity' => 999]);

        $differences = $this->inventory->reconcile();
        $mine        = array_values(array_filter(
            $differences,
            fn (array $row): bool => $row['main_product_detail_id'] === $detailId,
        ));

        $this->assertCount(1, $mine, 'Perubahan stok di luar ledger tidak terdeteksi.');
        $this->assertSame(0, bccomp('-1', $mine[0]['difference'], 6));
    }

    // ------------------------------------------------------------- bantuan

    private function receive(string $qty): void
    {
        $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::MATERIAL_RECEIPT,
            baseQty: $qty,
        );
    }

    private function issue(string $qty): void
    {
        $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::PRODUCTION_ISSUE,
            baseQty: $qty,
        );
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert([
            'name'       => 'INVTEST-GRAM',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->unitId = (int) $db->insertID();

        foreach (['INVTEST-SUBCON-A', 'INVTEST-SUBCON-B'] as $code) {
            $db->table('subcons')->insert([
                'code'       => $code,
                'name'       => $code,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $ids[] = (int) $db->insertID();
        }
        [$this->subconId, $this->otherSubconId] = $ids;

        $db->table('main_products')->insert([
            'code'       => 'INVTEST-COFFEE',
            'name'       => 'Inventory Test Coffee',
            'category'   => 'Material',
            'unit_id'    => $this->unitId,
            'quantity'   => 0,
            'status'     => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->productId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'INVTEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'INVTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'INVTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'INVTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'INVTEST-%'");
    }
}
