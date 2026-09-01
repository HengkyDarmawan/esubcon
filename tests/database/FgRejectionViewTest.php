<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\FgRejectionDisposition;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §57, §58, §66, §120.
 *
 * §58 melarang barang tolak diam-diam menjadi stok FG normal, dan meminta
 * keadaan karantina lebih dulu — lalu nasibnya ditentukan **secara sadar**.
 *
 * Port 15 membangun karantinanya, port 17 membuat isinya terlihat. Yang belum:
 * keputusannya tidak dapat diambil siapa pun, sehingga barangnya mengendap
 * selamanya. Karantina tanpa layar keputusan hanya menunda masalah.
 *
 * Test di berkas ini merender tabel keputusannya sungguhan, karena yang
 * dijaga adalah apa yang DAPAT DIPILIH operator — dan apakah akibat tiap
 * pilihan dinyatakan sebelum ia memilih.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class FgRejectionViewTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $mainSubconId;
    private int $unitId;
    private int $fgStockId;
    private int $transactionId;
    private int $deliveryDetailId;

    private ?int $previousMainId = null;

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

    // ----------------------------------------------------------- §58: pilihan

    /** Karantina adalah keadaan awal — ia tidak boleh muncul sebagai pilihan. */
    public function testQuarantineIsNotOfferedAsADecision(): void
    {
        $this->reject();

        $html = $this->renderTable();

        $this->assertStringNotContainsString(
            'value="QUARANTINE"',
            $html,
            '§58: karantina adalah keadaan awal, bukan keputusan.',
        );
    }

    public function testAllFourRealDispositionsAreOffered(): void
    {
        $this->reject();

        $html = $this->renderTable();

        foreach (['RETURN_TO_SUBCON', 'REWORK', 'SCRAP', 'ACCEPT_WITH_DEVIATION'] as $option) {
            $this->assertStringContainsString('value="' . $option . '"', $html);
        }
    }

    /**
     * Akibat SETIAP pilihan dinyatakan sebelum operator memilih.
     *
     * Keempatnya berbeda, dan perbedaannya bukan hal sepele: dua memindahkan
     * barang saat itu juga, dua lagi hanya menerbitkan retur dan meninggalkan
     * barangnya di karantina. Operator yang mengira keempatnya sama akan
     * menganggap barangnya sudah kembali padahal masih di gudangnya sendiri.
     */
    public function testEveryChoiceStatesItsEffectOnStock(): void
    {
        $this->reject();

        $html = $this->renderTable();

        $this->assertStringContainsString('karantina jadi stok baik', $html);
        $this->assertStringContainsString('karantina jadi barang rusak', $html);
        $this->assertStringContainsString('menerbitkan retur ke subcon', $html);
        $this->assertStringContainsString('Hanya
                    <em>Diterima dengan Penyimpangan</em>', $html);
    }

    /** §66: keputusan tidak dapat diubah diam-diam — operator diberi tahu. */
    public function testIrreversibilityIsStatedBeforeDeciding(): void
    {
        $this->reject();

        $html = $this->renderTable();

        $this->assertStringContainsString('tidak dapat diubah tanpa revisi', $html);
    }

    public function testRejectedQuantityAndReasonAreShown(): void
    {
        $this->reject();

        $html = $this->renderTable();

        $this->assertStringContainsString('>2<', $html, 'Qty yang ditolak harus terbaca.');
        $this->assertStringContainsString('Cacat jahitan', $html);
    }

    // ------------------------------------------------------ daftar mengosong

    /** Setelah diputuskan, barangnya tidak lagi muncul sebagai menunggu. */
    public function testDecidedItemLeavesTheList(): void
    {
        $this->reject();

        $rejectionId = (int) ServiceFactory::fgReceiptService()->quarantined($this->transactionId)[0]['id'];
        ServiceFactory::fgReceiptService()->decideDisposition($rejectionId, FgRejectionDisposition::SCRAP);

        $this->assertStringContainsString(
            'Tidak ada barang jadi yang menunggu keputusan',
            $this->renderTable(),
        );
    }

    public function testEmptyListIsStatedPlainly(): void
    {
        $this->assertStringContainsString(
            'Tidak ada barang jadi yang menunggu keputusan',
            $this->renderTable(),
        );
    }

    // -------------------------------------------- §58: langkah setelah putusan

    /**
     * Keputusan "dikembalikan ke subcon" belum memindahkan barangnya, jadi
     * layar harus menagih langkah berikutnya.
     *
     * Tanpa panel ini keputusan itu berhenti sebagai niat: barangnya keluar
     * dari daftar karantina, tidak pernah masuk retur, dan mengendap di gudang
     * IRC tanpa satu pun layar yang menyebutnya.
     */
    public function testAnItemDecidedForReturnIsListedAsAwaitingItsRetur(): void
    {
        $this->reject();
        $this->decide(FgRejectionDisposition::RETURN_TO_SUBCON);

        $html = $this->renderAwaiting();

        $this->assertStringContainsString('Menunggu Diterbitkan Returnya', $html);
        $this->assertStringContainsString('FGRTEST Subcon', $html, 'Tujuan returnya harus terbaca.');
        $this->assertStringContainsString('masih ada di', $html, 'Bahwa barangnya belum berpindah harus dinyatakan.');
    }

    /** Yang dimusnahkan tidak menunggu retur — barangnya tetap di IRC. */
    public function testAScrappedItemIsNotListedAsAwaitingARetur(): void
    {
        $this->reject();
        $this->decide(FgRejectionDisposition::SCRAP);

        $this->assertSame([], ServiceFactory::fgReceiptService()->awaitingReturn($this->transactionId));
    }

    /** Sekali returnya terbit, ia tidak boleh ditagih untuk kedua kalinya. */
    public function testTheItemLeavesTheListOnceItsReturIsIssued(): void
    {
        $this->reject();
        $this->decide(FgRejectionDisposition::RETURN_TO_SUBCON);

        $rejectionId = (int) ServiceFactory::fgReceiptService()->awaitingReturn($this->transactionId)[0]['id'];
        ServiceFactory::returService()->createFromRejections([$rejectionId]);

        $this->assertSame([], ServiceFactory::fgReceiptService()->awaitingReturn($this->transactionId));
    }

    /**
     * Retur yang terbit mengambil barangnya dari KARANTINA, bukan dari stok
     * baik — mengambilnya dari stok baik akan mengurangi barang yang justru
     * lolos pemeriksaan.
     */
    public function testTheIssuedReturDrawsFromQuarantine(): void
    {
        $this->reject();
        $this->decide(FgRejectionDisposition::RETURN_TO_SUBCON);

        $rejectionId = (int) ServiceFactory::fgReceiptService()->awaitingReturn($this->transactionId)[0]['id'];
        $returId     = ServiceFactory::returService()->createFromRejections([$rejectionId]);

        $line = ServiceFactory::returService()->find($returId)['details'][0];

        $this->assertSame('QUARANTINE', $line['condition_out']);
        $this->assertSame(0, bccomp('2', (string) $line['qty'], 6));
        $this->assertSame($rejectionId, (int) $line['fg_rejection_id'], 'Asal barangnya harus tetap terbaca.');
    }

    // ------------------------------------------------------------- bantuan

    private function renderAwaiting(): string
    {
        return view('fg_rejections/_awaiting_return', [
            'awaitingReturn' => ServiceFactory::fgReceiptService()->awaitingReturn($this->transactionId),
        ]);
    }

    private function decide(FgRejectionDisposition $disposition): void
    {
        $rejectionId = (int) ServiceFactory::fgReceiptService()->quarantined($this->transactionId)[0]['id'];
        ServiceFactory::fgReceiptService()->decideDisposition($rejectionId, $disposition);
    }

    private function renderTable(): string
    {
        return view('fg_rejections/_decision_table', [
            'quarantined'  => ServiceFactory::fgReceiptService()->quarantined($this->transactionId),
            'dispositions' => array_values(array_filter(
                FgRejectionDisposition::cases(),
                static fn (FgRejectionDisposition $d): bool => $d !== FgRejectionDisposition::QUARANTINE,
            )),
        ]);
    }

    /** Terima 10, terima baik 8 — dua ditolak (§132). */
    private function reject(): void
    {
        ServiceFactory::fgReceiptService()->recordAcceptance(
            $this->deliveryDetailId,
            receivedQty: '10',
            acceptedQty: '8',
            rejectNote: 'Cacat jahitan',
        );
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'FGRTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];
        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'FGRTEST-IRC', 'name' => 'FGRTEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'FGRTEST-SC', 'name' => 'FGRTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'FGRTEST-FG', 'name' => 'FGRTEST FG', 'category' => 'FG',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $productId = (int) $db->insertID();

        foreach ([$this->subconId, $this->mainSubconId] as $owner) {
            $db->table('main_product_details')->insert([
                'main_product_id' => $productId, 'subcon_id' => $owner, 'quantity' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stockIds[] = (int) $db->insertID();
        }
        $this->fgStockId = $stockIds[0];

        $db->table('transactions')->insert([
            'code' => 'FGRTEST-TX', 'name_sj' => 'FGRTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        $db->table('delivery_products')->insert([
            'date' => date('Y-m-d'), 'code' => 'FGRTEST-DLV', 'status' => 'confirm',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        $db->table('delivery_product_details')->insert([
            'delivery_product_id' => $deliveryId, 'product_id' => $this->fgStockId,
            'transaction_id' => $this->transactionId, 'qty' => 10, 'qty_received' => 0,
            'price' => 0, 'price_service' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->deliveryDetailId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type IN ('fg_rejection','delivery_product_detail','retur')");

        // Retur yang terbit dari keputusan karantina harus ikut dibersihkan:
        // barisnya merujuk produk fixture, sehingga produknya tidak dapat
        // dihapus selama retur itu masih ada.
        $db->query("DELETE FROM document_references WHERE target_document_type = 'retur'
                      AND target_document_id IN (SELECT retur_id FROM retur_details WHERE main_product_id IN
                          (SELECT id FROM main_products WHERE code LIKE 'FGRTEST-%'))");
        $db->query("DELETE FROM returs WHERE id IN (SELECT retur_id FROM retur_details WHERE main_product_id IN
                          (SELECT id FROM main_products WHERE code LIKE 'FGRTEST-%'))");
        $db->query("DELETE FROM retur_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'FGRTEST-%')");

        $db->query("DELETE FROM fg_rejections WHERE delivery_product_detail_id IN (SELECT dpd.id FROM delivery_product_details dpd JOIN delivery_products dp ON dp.id = dpd.delivery_product_id WHERE dp.code LIKE 'FGRTEST-%')");
        $db->query("DELETE FROM delivery_product_details WHERE delivery_product_id IN (SELECT id FROM delivery_products WHERE code LIKE 'FGRTEST-%')");
        $db->query("DELETE FROM delivery_products WHERE code LIKE 'FGRTEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'FGRTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'FGRTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'FGRTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'FGRTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'FGRTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'FGRTEST-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
