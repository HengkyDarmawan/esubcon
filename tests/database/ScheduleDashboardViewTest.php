<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\FgRejectionDisposition;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §42, §44, §56, §57, §58, §117, §120, §121.
 *
 * §121 menutup pasalnya dengan larangan yang tegas:
 *
 *   > Jangan menghitung penyelesaian hanya dari kuantitas yang dikirim.
 *
 * Seperti §112 pada port 9, larangan itu tidak dapat dijaga oleh test service
 * saja — yang dilanggar adalah **angka yang muncul di layar**. Test di berkas
 * ini merender ketiga panelnya sungguhan.
 *
 * Skenario yang dipakai adalah contoh §132: target 100, kirim 10, terima fisik
 * 10, terima baik 8, tolak 2 → outstanding 92.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class ScheduleDashboardViewTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $mainSubconId;
    private int $unitId;
    private int $fgStockId;
    private int $materialStockId;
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

    // ------------------------------------------------------------- §121

    /**
     * Inti §121: keempat angkanya terpisah, dan yang dikirim tidak boleh
     * disamakan dengan yang memenuhi schedule.
     */
    public function testFulfillmentPanelSeparatesShippedFromAccepted(): void
    {
        $this->acceptPartially();

        $html = $this->renderFulfillment();

        foreach (['Target Schedule', 'Dikirim', 'Diterima Fisik', 'Diterima Baik', 'Ditolak', 'Outstanding'] as $label) {
            $this->assertStringContainsString($label, $html, "§121: kolom `{$label}` harus terlihat.");
        }

        // Contoh §132: outstanding 92, bukan 90 (yang akan muncul bila
        // dihitung dari qty dikirim).
        $this->assertStringContainsString('>92<', $html, '§56: outstanding dihitung dari yang diterima baik.');
    }

    public function testFulfillmentPanelStatesTheRule(): void
    {
        $this->acceptPartially();

        $html = $this->renderFulfillment();

        $this->assertStringContainsString('bukan dari yang dikirim', $html, '§121 harus dinyatakan, bukan diasumsikan.');
    }

    /**
     * Bentuk paling telanjang dari §121: barang SUDAH dikirim 10, tetapi belum
     * satu pun diterima-baik. Outstanding karena itu masih 100 penuh.
     *
     * Kalau pemenuhan dihitung dari qty dikirim — seperti dua query lama di
     * `DeliveryProduct` — angka ini akan berbunyi 90, dan schedule tampak
     * hampir selesai padahal belum ada apa pun yang diterima.
     */
    public function testShippedAloneDoesNotFulfilAnything(): void
    {
        $html = $this->renderFulfillment();

        $this->assertStringContainsString('>10<', $html, 'Yang dikirim tetap terbaca.');
        $this->assertStringContainsString('>100<', $html, 'Outstanding masih penuh — belum ada yang diterima baik.');
    }

    // -------------------------------------------------------- §58, §120

    /** Karantina yang tidak terlihat di layar sama saja dengan tidak ada. */
    public function testQuarantinePanelShowsRejectedGoodsAwaitingDecision(): void
    {
        $this->acceptPartially();

        $html = $this->renderQuarantine();

        $this->assertStringContainsString('Menunggu Keputusan', $html);
        $this->assertStringContainsString('>2<', $html, 'Qty yang ditolak harus terbaca.');
        $this->assertStringContainsString('tidak</strong> masuk stok FG normal', $html);
    }

    /** Setelah diputuskan, barangnya tidak lagi menunggu. */
    public function testQuarantinePanelEmptiesOnceDecided(): void
    {
        $this->acceptPartially();

        $rejectionId = (int) ServiceFactory::fgReceiptService()->quarantined($this->transactionId)[0]['id'];
        ServiceFactory::fgReceiptService()->decideDisposition($rejectionId, FgRejectionDisposition::SCRAP);

        // CI4 menyisipkan komentar DEBUG-VIEW saat debug aktif, jadi yang
        // diperiksa adalah tidak adanya ISI panel — bukan string kosong.
        $this->assertStringNotContainsString('Menunggu Keputusan', $this->renderQuarantine());
    }

    public function testQuarantinePanelIsEmptyWhenNothingWasRejected(): void
    {
        ServiceFactory::fgReceiptService()->recordAcceptance($this->deliveryDetailId, '10', '10');

        // CI4 menyisipkan komentar DEBUG-VIEW saat debug aktif, jadi yang
        // diperiksa adalah tidak adanya ISI panel — bukan string kosong.
        $this->assertStringNotContainsString('Menunggu Keputusan', $this->renderQuarantine());
    }

    // ------------------------------------------------------------- §117

    /**
     * §117: usulan BOM dan pengeluaran sebenarnya berdampingan — perbedaan
     * antara rencana dan kejadian hanya terlihat bila keduanya sebaris (§42).
     */
    public function testConsumptionPanelShowsRecommendedBesideActual(): void
    {
        $this->issueMaterial(recommended: '500', issued: '520');

        $html = $this->renderConsumption();

        $this->assertStringContainsString('Usulan BOM', $html);
        $this->assertStringContainsString('Dikeluarkan', $html);
        $this->assertStringContainsString('Selisih', $html);
        $this->assertStringContainsString('>520<', $html);
        $this->assertStringContainsString('>20<', $html, 'Selisih rencana vs kejadian harus terbaca.');
    }

    /** §44 dinyatakan di layar, bukan hanya dijaga di kode. */
    public function testConsumptionPanelStatesThatOutputDoesNotDetermineConsumption(): void
    {
        $this->issueMaterial(recommended: '500', issued: '500');

        $this->assertStringContainsString(
            'tidak</em> dihitung dari jumlah barang jadi',
            $this->renderConsumption(),
        );
    }

    /** §43: pengembalian mengurangi konsumsi, tanpa menyunting pengeluarannya. */
    public function testConsumptionPanelNetsReturns(): void
    {
        $issueId = $this->issueMaterial(recommended: '500', issued: '500');

        ServiceFactory::materialIssueService()->returnMaterial($issueId, [[
            'material_id' => $this->materialStockId, 'returned_qty' => '20',
        ]]);

        $html = $this->renderConsumption();

        $this->assertStringContainsString('>500<', $html, 'Pengeluaran aslinya tetap terbaca.');
        $this->assertStringContainsString('>480<', $html, 'Konsumsi bersih = 500 - 20.');
    }

    public function testConsumptionPanelIsEmptyWithoutAnyIssueDocument(): void
    {
        // CI4 menyisipkan komentar DEBUG-VIEW saat debug aktif, jadi yang
        // diperiksa adalah tidak adanya ISI panel — bukan string kosong.
        $this->assertStringNotContainsString('Pengeluaran Material Produksi', $this->renderConsumption());
    }

    // ------------------------------------------------------------- bantuan

    private function renderFulfillment(): string
    {
        return view('transactions/_schedule_fulfillment', [
            'fulfillment' => ServiceFactory::fgReceiptService()->fulfillmentOf($this->transactionId),
        ]);
    }

    private function renderQuarantine(): string
    {
        return view('transactions/_fg_quarantine', [
            'quarantined' => ServiceFactory::fgReceiptService()->quarantined($this->transactionId),
        ]);
    }

    private function renderConsumption(): string
    {
        $data = ServiceFactory::materialIssueService()->consumptionForTransaction($this->transactionId);

        return view('transactions/_material_consumption', [
            'issues'      => $data['issues'],
            'consumption' => $data['consumption'],
        ]);
    }

    /** Contoh §132: terima fisik 10, terima baik 8, tolak 2. */
    private function acceptPartially(): void
    {
        ServiceFactory::fgReceiptService()->recordAcceptance(
            $this->deliveryDetailId,
            receivedQty: '10',
            acceptedQty: '8',
            rejectNote: 'Cacat jahitan',
        );
    }

    private function issueMaterial(string $recommended, string $issued): int
    {
        return ServiceFactory::materialIssueService()->issue(
            $this->subconId,
            [[
                'material_id'     => $this->materialStockId,
                'recommended_qty' => $recommended,
                'issued_qty'      => $issued,
                'variance_reason' => 'Tumpah',
            ]],
            transactionId: $this->transactionId,
        );
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'SDTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];
        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'SDTEST-IRC', 'name' => 'SDTEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'SDTEST-SC', 'name' => 'SDTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        // FG dan material, masing-masing dengan baris stoknya.
        foreach ([['SDTEST-FG', 'FG'], ['SDTEST-MAT', 'Material']] as [$code, $category]) {
            $db->table('main_products')->insert([
                'code' => $code, 'name' => $code, 'category' => $category,
                'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $productId = (int) $db->insertID();

            $db->table('main_product_details')->insert([
                'main_product_id' => $productId, 'subcon_id' => $this->subconId,
                'quantity' => $category === 'Material' ? 1000 : 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stockIds[] = (int) $db->insertID();

            // Baris stok IRC untuk FG.
            if ($category === 'FG') {
                $db->table('main_product_details')->insert([
                    'main_product_id' => $productId, 'subcon_id' => $this->mainSubconId, 'quantity' => 0,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        [$this->fgStockId, $this->materialStockId] = $stockIds;

        $db->table('transactions')->insert([
            'code' => 'SDTEST-TX', 'name_sj' => 'SDTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        // Target schedule 100 pcs (§132).
        $db->table('transaction_details')->insert([
            'transaction_id' => $this->transactionId, 'product_id' => $this->fgStockId,
            'code' => 'SDTEST-DET', 'qty' => 100, 'description' => 'SDTEST',
            'total' => 0, 'balance' => 0, 'created_by' => 1, 'updated_by' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $db->table('delivery_products')->insert([
            'date' => date('Y-m-d'), 'code' => 'SDTEST-DLV', 'status' => 'confirm',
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

        $db->query("DELETE FROM audit_logs WHERE entity_type IN ('fg_rejection','delivery_product_detail','material_issue','material_return')");
        $db->query("DELETE FROM document_references WHERE source_document_code LIKE 'SDTEST-%' OR source_document_code LIKE 'MIS-%' OR target_document_code LIKE 'MIS-%'");
        $db->query("DELETE FROM fg_rejections WHERE delivery_product_detail_id IN (SELECT dpd.id FROM delivery_product_details dpd JOIN delivery_products dp ON dp.id = dpd.delivery_product_id WHERE dp.code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM delivery_product_details WHERE delivery_product_id IN (SELECT id FROM delivery_products WHERE code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM delivery_products WHERE code LIKE 'SDTEST-%'");
        $db->query("DELETE FROM material_return_items WHERE material_return_id IN (SELECT r.id FROM material_returns r JOIN subcons s ON s.id = r.subcon_id WHERE s.code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM material_returns WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM material_issue_items WHERE material_issue_id IN (SELECT i.id FROM material_issues i JOIN subcons s ON s.id = i.subcon_id WHERE s.code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM material_issues WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM transaction_details WHERE transaction_id IN (SELECT id FROM transactions WHERE code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'SDTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'SDTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'SDTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'SDTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'SDTEST-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
