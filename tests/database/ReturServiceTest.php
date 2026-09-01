<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Enums\ReturDirection;
use App\Enums\StockCondition;
use App\Exceptions\BusinessRuleException;
use App\Services\ReturService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §34, §35, §37, §58, §64, §66.
 *
 * Retur menyentuh dua gudang sekaligus, jadi ia adalah tempat paling mudah bagi
 * barang untuk hilang: dikurangi di satu sisi tanpa ditambahkan di sisi lain.
 * Yang dikunci di berkas ini karena itu bukan "kolomnya terisi", melainkan:
 *
 *   - jumlah seluruh ledger tidak bergeser oleh perpindahan mana pun;
 *   - yang bertambah adalah qty DITERIMA, bukan qty dikirim (§37);
 *   - satu retur dapat memuat barang dari beberapa transaksi (§64);
 *   - membatalkan retur mengembalikan stoknya, bukan menghapusnya.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class ReturServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private ReturService $returs;

    private int $mainSubconId;
    private int $subconId;
    private int $otherSubconId;
    private int $productId;
    private int $unitId;
    private int $transactionA;
    private int $transactionB;
    private ?int $previousMainId = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->returs = ServiceFactory::returService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------- penerbitan surat jalan

    public function testCreateReducesSenderStockImmediately(): void
    {
        $this->stock($this->subconId, '100');

        $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '30', 'transaction_id' => $this->transactionA]],
        );

        // Barangnya sudah berangkat; membiarkannya tetap di stok berarti ia
        // masih tampak siap pakai dan dapat dijanjikan dua kali.
        $this->assertSame(0, bccomp('70', $this->balance($this->subconId), 6));
    }

    public function testCreateIssuesADocumentNumberPerDirection(): void
    {
        $this->stock($this->subconId, '100');
        $this->stock($this->mainSubconId, '100', StockCondition::QUARANTINE);

        $material = $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '5']],
        );

        $fg = $this->returs->create(
            direction: ReturDirection::FG_TO_SUBCON,
            fromSubconId: $this->mainSubconId,
            toSubconId: $this->subconId,
            lines: [[
                'main_product_id' => $this->productId,
                'qty'             => '5',
                'condition_out'   => StockCondition::QUARANTINE,
            ]],
        );

        $this->assertStringStartsWith('RTR', (string) $this->returs->find($material)['code']);
        $this->assertStringStartsWith('RTRFG', (string) $this->returs->find($fg)['code']);
    }

    /**
     * §64: satu retur memuat barang dari BEBERAPA transaksi, dan relasinya
     * tercatat ke semuanya. Kolom tunggal di header — bentuk lamanya — hanya
     * dapat menyebut salah satu, dan akhirnya dikosongkan.
     */
    public function testOneReturCanSpanSeveralTransactions(): void
    {
        $this->stock($this->subconId, '100');

        $returId = $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [
                ['main_product_id' => $this->productId, 'qty' => '10', 'transaction_id' => $this->transactionA],
                ['main_product_id' => $this->productId, 'qty' => '15', 'transaction_id' => $this->transactionB],
            ],
        );

        $details = $this->returs->find($returId)['details'];
        $this->assertCount(2, $details);
        $this->assertSame(
            [$this->transactionA, $this->transactionB],
            array_map(static fn (array $d): int => (int) $d['transaction_id'], $details),
        );

        $sources = ServiceFactory::documentReferenceService()->sourcesOf(DocumentType::RETUR, $returId);
        $this->assertCount(2, $sources, 'Relasi hanya tercatat ke sebagian transaksi asalnya.');
    }

    public function testReturBeyondAvailableStockIsRejected(): void
    {
        $this->stock($this->subconId, '5');

        $this->expectException(BusinessRuleException::class);

        $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '9']],
        );
    }

    /**
     * Barang karantina diretur dari saldo KARANTINA, bukan dari stok baik.
     * Mengambilnya dari stok baik akan mengurangi barang yang justru lolos
     * pemeriksaan.
     */
    public function testFgReturDrawsFromTheQuarantineBalance(): void
    {
        $this->stock($this->mainSubconId, '8');
        $this->stock($this->mainSubconId, '2', StockCondition::QUARANTINE);

        $this->returs->create(
            direction: ReturDirection::FG_TO_SUBCON,
            fromSubconId: $this->mainSubconId,
            toSubconId: $this->subconId,
            lines: [[
                'main_product_id' => $this->productId,
                'qty'             => '2',
                'condition_out'   => StockCondition::QUARANTINE,
            ]],
        );

        $this->assertSame(0, bccomp('0', $this->balance($this->mainSubconId, StockCondition::QUARANTINE), 6));
        $this->assertSame(0, bccomp('8', $this->balance($this->mainSubconId), 6), 'Stok baik ikut terpotong.');
    }

    public function testReturBetweenTheSamePartyIsRejected(): void
    {
        $this->stock($this->subconId, '10');

        $this->expectException(BusinessRuleException::class);

        $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->subconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '1']],
        );
    }

    // ------------------------------------------------------- §37: konfirmasi

    public function testConfirmCreditsReceiverWithWhatWasActuallyReceived(): void
    {
        $this->stock($this->mainSubconId, '10', StockCondition::QUARANTINE);

        $returId = $this->returs->create(
            direction: ReturDirection::FG_TO_SUBCON,
            fromSubconId: $this->mainSubconId,
            toSubconId: $this->subconId,
            lines: [[
                'main_product_id' => $this->productId,
                'qty'             => '10',
                'condition_out'   => StockCondition::QUARANTINE,
            ]],
        );

        $detailId = (int) $this->returs->find($returId)['details'][0]['id'];
        $this->returs->confirm($returId, [$detailId => '8']);

        // §37: yang bertambah adalah yang DITERIMA, bukan yang dikirim.
        $this->assertSame(0, bccomp('8', $this->balance($this->subconId), 6));

        // Yang tidak sampai belum keluar dari tanggungan pengirim.
        $this->assertSame(0, bccomp('2', $this->balance($this->mainSubconId, StockCondition::QUARANTINE), 6));
    }

    /**
     * Pembuktian utamanya: apa pun yang terjadi, jumlah seluruh ledger tidak
     * bergeser. Retur memindahkan barang, bukan menciptakan atau
     * menghilangkannya.
     */
    public function testTheTotalNeverChangesAcrossTheWholeReturCycle(): void
    {
        $this->stock($this->mainSubconId, '10', StockCondition::QUARANTINE);

        $before = $this->totalLedger();

        $returId = $this->returs->create(
            direction: ReturDirection::FG_TO_SUBCON,
            fromSubconId: $this->mainSubconId,
            toSubconId: $this->subconId,
            lines: [[
                'main_product_id' => $this->productId,
                'qty'             => '10',
                'condition_out'   => StockCondition::QUARANTINE,
            ]],
        );

        $this->assertSame(0, bccomp(bcsub($before, '10', 6), $this->totalLedger(), 6), 'Barang sedang di jalan.');

        $detailId = (int) $this->returs->find($returId)['details'][0]['id'];
        $this->returs->confirm($returId, [$detailId => '8']);

        $this->assertSame(0, bccomp($before, $this->totalLedger(), 6), 'Ada stok yang menguap dalam retur.');
        $this->assertSame([], $this->reconcileMine());
    }

    /**
     * §34/§35: material yang kembali ke IRC TIDAK bertambah di ledger ini.
     * Menambahkannya akan menciptakan barang yang tidak pernah dihitung keluar.
     */
    public function testMaterialReturDoesNotCreditIrcStock(): void
    {
        $this->stock($this->subconId, '100');

        $returId = $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '30']],
        );

        $this->returs->confirm($returId);

        $this->assertSame(0, bccomp('70', $this->balance($this->subconId), 6));
        $this->assertSame(0, bccomp('0', $this->balance($this->mainSubconId), 6));
    }

    public function testReceivingMoreThanWasSentIsRejected(): void
    {
        $this->stock($this->subconId, '100');

        $returId = $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '10']],
        );

        $detailId = (int) $this->returs->find($returId)['details'][0]['id'];

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak dapat bertambah/');

        $this->returs->confirm($returId, [$detailId => '11']);
    }

    /** §66: dokumen final tidak dikonfirmasi dua kali. */
    public function testAConfirmedReturCannotBeConfirmedAgain(): void
    {
        $this->stock($this->subconId, '100');

        $returId = $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '10']],
        );
        $this->returs->confirm($returId);

        $after = $this->totalLedger();

        try {
            $this->returs->confirm($returId);
            $this->fail('Konfirmasi ulang seharusnya ditolak.');
        } catch (BusinessRuleException) {
            // diharapkan
        }

        $this->assertSame(0, bccomp($after, $this->totalLedger(), 6));
    }

    // -------------------------------------------------------- pembatalannya

    public function testCancellingADraftReturnsTheStockToTheSender(): void
    {
        $this->stock($this->subconId, '100');

        $returId = $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '30']],
        );

        $this->returs->cancel($returId);

        // Kalau stoknya tidak dikembalikan, barangnya hilang justru karena
        // pengirimannya dibatalkan.
        $this->assertSame(0, bccomp('100', $this->balance($this->subconId), 6));
        $this->assertNull($this->returs->find($returId));
        $this->assertSame([], $this->reconcileMine());
    }

    public function testAConfirmedReturCannotBeCancelled(): void
    {
        $this->stock($this->subconId, '100');

        $returId = $this->returs->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $this->subconId,
            toSubconId: $this->mainSubconId,
            lines: [['main_product_id' => $this->productId, 'qty' => '10']],
        );
        $this->returs->confirm($returId);

        $this->expectException(BusinessRuleException::class);

        $this->returs->cancel($returId);
    }

    // ------------------------------------------------------------- bantuan

    private function stock(int $subconId, string $qty, StockCondition $condition = StockCondition::GOOD): void
    {
        ServiceFactory::inventoryService()->post(
            subconId: $subconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::OPENING_BALANCE,
            baseQty: $qty,
            condition: $condition,
        );
    }

    private function balance(int $subconId, StockCondition $condition = StockCondition::GOOD): string
    {
        return ServiceFactory::inventoryService()->balance($subconId, $this->productId, $condition);
    }

    private function totalLedger(): string
    {
        $row = db_connect()->table('inventory_movements')
            ->selectSum('base_qty', 'total')
            ->where('main_product_id', $this->productId)
            ->get()->getFirstRow('array');

        return bcadd((string) ($row['total'] ?? 0), '0', 6);
    }

    /** @return list<array<string, mixed>> */
    private function reconcileMine(): array
    {
        return array_values(array_filter(
            ServiceFactory::inventoryService()->reconcile(),
            fn (array $row): bool => (int) $row['main_product_id'] === $this->productId,
        ));
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'RTRTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        // §3: PT IRC adalah satu-satunya perusahaan utama. Yang ada dipinjam
        // sementara supaya test tidak bergantung pada data produksi.
        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'RTRTEST-IRC', 'name' => 'RTRTEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        foreach (['RTRTEST-SC', 'RTRTEST-SC2'] as $code) {
            $db->table('subcons')->insert([
                'code' => $code, 'name' => $code, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $ids[] = (int) $db->insertID();
        }
        [$this->subconId, $this->otherSubconId] = $ids;

        $db->table('main_products')->insert([
            'code' => 'RTRTEST-P', 'name' => 'RTRTEST Product', 'category' => 'Material',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->productId = (int) $db->insertID();

        foreach (['RTRTEST-TX1', 'RTRTEST-TX2'] as $code) {
            $db->table('transactions')->insert([
                'code' => $code, 'name_sj' => $code, 'subcon_id' => $this->subconId,
                'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
            ]);
            $txIds[] = (int) $db->insertID();
        }
        [$this->transactionA, $this->transactionB] = $txIds;
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type = 'retur'");
        $db->query("DELETE FROM document_references WHERE source_document_code LIKE 'RTRTEST-%' OR target_document_code LIKE 'RTR%'");
        $db->query("DELETE FROM retur_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'RTRTEST-%')");
        $db->query("DELETE FROM returs WHERE from_subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'RTRTEST-%')
                       OR to_subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'RTRTEST-%')");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'RTRTEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'RTRTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'RTRTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'RTRTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'RTRTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'RTRTEST-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
