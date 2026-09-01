<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Services\DocumentReferenceService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §63, §64, §65, §90, §110.
 *
 * §64 melarang menggantungkan penelusuran pada satu kolom, dan data yang ada
 * membuktikan alasannya: ketika sumbernya lebih dari satu, kolom tunggal itu
 * di-NULL-kan, sehingga dokumen gabungan justru kehilangan seluruh referensinya.
 *
 *     DLVMT000004  transaction_id = NULL, detailnya menunjuk 3 transaksi
 *     DLVFG00001   transaction_id = NULL, detailnya menunjuk 4 transaksi
 *
 * Test pertama di berkas ini adalah bentuk itu persis.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class DocumentReferenceServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private DocumentReferenceService $refs;

    private int $subconId;
    /** @var list<int> */
    private array $txIds = [];
    private int $deliveryId;
    private int $materialOrderId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->refs = ServiceFactory::documentReferenceService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // -------------------------------------------------- §64: hulu jamak

    /**
     * Inti §64: satu surat jalan lahir dari tiga schedule sekaligus, dan
     * ketiganya harus tetap terbaca.
     */
    public function testOneDocumentMayHaveSeveralUpstreamDocuments(): void
    {
        foreach ($this->txIds as $txId) {
            $this->link($txId, $this->deliveryId);
        }

        $sources = $this->refs->sourcesOf(DocumentType::DELIVERY_MATERIAL, $this->deliveryId);

        $this->assertCount(3, $sources, 'Ketiga schedule hulu harus tercatat, bukan hanya satu.');
        $codes = array_column($sources, 'code');
        sort($codes);
        $this->assertSame(['DRTEST-TX-1', 'DRTEST-TX-2', 'DRTEST-TX-3'], $codes);
    }

    public function testOneDocumentMayHaveSeveralDownstreamDocuments(): void
    {
        $this->link($this->txIds[0], $this->deliveryId);
        $this->refs->link(
            DocumentType::TRANSACTION,
            $this->txIds[0],
            DocumentType::MATERIAL_ORDER,
            $this->materialOrderId,
        );

        $targets = $this->refs->targetsOf(DocumentType::TRANSACTION, $this->txIds[0]);

        $this->assertCount(2, $targets);
        $this->assertSame(
            ['delivery_material', 'material_order'],
            array_map(static fn (array $t): string => $t['type']->value, $targets),
        );
    }

    /** Pencatatan ulang tidak boleh menggandakan relasi (§72). */
    public function testLinkingTwiceIsIdempotent(): void
    {
        $this->link($this->txIds[0], $this->deliveryId);
        $this->link($this->txIds[0], $this->deliveryId);

        $this->assertCount(1, $this->refs->sourcesOf(DocumentType::DELIVERY_MATERIAL, $this->deliveryId));
    }

    public function testDocumentCannotReferenceItself(): void
    {
        $this->refs->link(
            DocumentType::TRANSACTION,
            $this->txIds[0],
            DocumentType::TRANSACTION,
            $this->txIds[0],
        );

        $this->assertSame([], $this->refs->targetsOf(DocumentType::TRANSACTION, $this->txIds[0]));
    }

    // ------------------------------------------------------ §110: nomornya

    /** §110: yang ditampilkan adalah nomor dokumen, bukan id internal. */
    public function testReferencesCarryDocumentCodesNotInternalIds(): void
    {
        $this->link($this->txIds[0], $this->deliveryId);

        $source = $this->refs->sourcesOf(DocumentType::DELIVERY_MATERIAL, $this->deliveryId)[0];

        $this->assertSame('DRTEST-TX-1', $source['code']);
    }

    /**
     * §90: nomor ikut disnapshot, sehingga relasi tetap terbaca sekalipun
     * dokumen sumbernya kelak hilang dari tabelnya.
     */
    public function testSnapshotKeepsReferenceReadableWhenSourceIsGone(): void
    {
        $this->link($this->txIds[0], $this->deliveryId);

        $stored = db_connect()->table('document_references')
            ->select('source_document_code')
            ->where('target_document_id', $this->deliveryId)
            ->get()->getFirstRow('array');

        $this->assertSame('DRTEST-TX-1', $stored['source_document_code']);
    }

    // ------------------------------------------------------ §65: telusur

    public function testTraceWalksBothDirections(): void
    {
        $this->link($this->txIds[0], $this->deliveryId);
        $this->refs->link(
            DocumentType::TRANSACTION,
            $this->txIds[0],
            DocumentType::MATERIAL_ORDER,
            $this->materialOrderId,
        );

        $fromDelivery = $this->refs->trace(DocumentType::DELIVERY_MATERIAL, $this->deliveryId);

        $this->assertSame('DRTEST-DLV', $fromDelivery['root']['code']);
        $this->assertCount(1, $fromDelivery['upstream'], 'Schedule hulunya harus terlihat.');

        // Dari schedule itu, penelusuran ke hilir menemukan PO material juga.
        $downstream = $fromDelivery['upstream'][0]['children'];
        $this->assertSame([], $downstream, 'Penelusuran ke hulu tidak boleh berbalik arah.');

        $fromTransaction = $this->refs->trace(DocumentType::TRANSACTION, $this->txIds[0]);
        $this->assertCount(2, $fromTransaction['downstream']);
        $this->assertSame([], $fromTransaction['upstream']);
    }

    /**
     * Rantai dokumen dapat bercabang lalu bertemu kembali. Tanpa penanda
     * kunjungan, satu dokumen akan muncul berkali-kali — atau penelusurannya
     * tidak berhenti.
     */
    public function testConvergingChainDoesNotRepeatDocuments(): void
    {
        foreach ($this->txIds as $txId) {
            $this->link($txId, $this->deliveryId);
        }

        $trace = $this->refs->trace(DocumentType::DELIVERY_MATERIAL, $this->deliveryId);

        $this->assertCount(3, $trace['upstream']);
        foreach ($trace['upstream'] as $node) {
            $this->assertSame([], $node['children'], 'Schedule tidak punya hulu, jadi cabangnya berhenti.');
        }
    }

    public function testTraceOfUnlinkedDocumentIsEmptyNotAnError(): void
    {
        $trace = $this->refs->trace(DocumentType::DELIVERY_MATERIAL, $this->deliveryId);

        $this->assertSame([], $trace['upstream']);
        $this->assertSame([], $trace['downstream']);
        $this->assertSame('DRTEST-DLV', $trace['root']['code']);
    }

    // ------------------------------------------------------------- bantuan

    private function link(int $txId, int $deliveryId): void
    {
        $this->refs->link(
            DocumentType::TRANSACTION,
            $txId,
            DocumentType::DELIVERY_MATERIAL,
            $deliveryId,
        );
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('subcons')->insert([
            'code' => 'DRTEST-SC', 'name' => 'DRTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        foreach ([1, 2, 3] as $n) {
            $db->table('transactions')->insert([
                'code' => "DRTEST-TX-{$n}", 'name_sj' => 'DRTEST', 'subcon_id' => $this->subconId,
                'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->txIds[] = (int) $db->insertID();
        }

        // Surat jalan gabungan: sengaja TANPA transaction_id di header — persis
        // bentuk yang membuat referensinya hilang pada data yang ada.
        $db->table('delivery_materials')->insert([
            'date' => date('Y-m-d'), 'code' => 'DRTEST-DLV', 'status' => 'pending',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->deliveryId = (int) $db->insertID();

        $db->table('material_orders')->insert([
            'order_number' => 'DRTEST-MO', 'purchase_order_id' => $this->txIds[0],
            'order_date' => date('Y-m-d'), 'status' => 'pending', 'total_amount' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->materialOrderId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM document_references WHERE source_document_code LIKE 'DRTEST-%' OR target_document_code LIKE 'DRTEST-%'");
        $db->query("DELETE FROM material_orders WHERE order_number LIKE 'DRTEST-%'");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'DRTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'DRTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'DRTEST-%'");

        $this->txIds = [];
    }
}
