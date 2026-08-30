<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §63, §65, §69, §92, §110, §149.
 *
 * Jejak audit dan rantai dokumen sudah **tercatat lengkap** sejak port 12 dan
 * 13. Yang tidak ada adalah pembacanya: `historyFor()` menuntut nomor
 * dokumennya diketahui lebih dulu, dan `trace()` hanya dipanggil dari satu layar
 * schedule serta satu perintah CLI.
 *
 * Akibatnya pertanyaan yang paling sering diajukan tidak dapat dijawab sama
 * sekali: "siapa yang mengubah harga bulan lalu?", "persetujuan apa saja pekan
 * ini?". Jejak yang tersimpan tetapi tidak dapat ditelusuri hanya memberi rasa
 * aman.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class AuditLogViewTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $userId;
    private int $roleId;
    private int $transactionAId;
    private int $transactionBId;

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

    // ------------------------------------------------------ §69: penelusuran

    /**
     * Inti port ini: jejaknya dapat ditelusuri TANPA mengetahui dokumen mana
     * yang dicari. `historyFor()` tidak dapat menjawab ini sama sekali.
     */
    public function testTheTrailCanBeSearchedWithoutKnowingTheDocument(): void
    {
        $this->log('PRICE_CHANGED', 'main_pricelist', 1, ['price' => 1000], ['price' => 1200]);
        $this->log('APPROVED', 'material_request', 2, null, null);

        $result = ServiceFactory::auditService()->search(['action' => 'PRICE_CHANGED']);

        $this->assertSame(1, $result['total']);
        $this->assertSame('PRICE_CHANGED', $result['rows'][0]['action']);
    }

    public function testTheTrailCanBeNarrowedByEntityAndByUser(): void
    {
        $this->log('PRICE_CHANGED', 'main_pricelist', 1, ['price' => 1000], ['price' => 1200]);
        $this->log('PRICE_CHANGED', 'main_bom', 3, null, null);

        $audit = ServiceFactory::auditService();

        $this->assertSame(1, $audit->search(['entity_type' => 'main_bom'])['total']);
        $this->assertSame(2, $audit->search(['user_id' => $this->userId])['total']);
    }

    /**
     * "Sampai tanggal X" harus memuat SELURUH hari itu. Tanpa jamnya, kejadian
     * pada tanggal tersebut terpotong seluruhnya — dan yang mencari akan
     * menyimpulkan tidak ada apa-apa.
     */
    public function testTheEndDateIncludesTheWholeDay(): void
    {
        $this->log('APPROVED', 'material_request', 2, null, null);

        $today = date('Y-m-d');

        $this->assertSame(
            1,
            ServiceFactory::auditService()->search(['date_from' => $today, 'date_to' => $today])['total'],
        );
    }

    /**
     * Jumlahnya harus menggambarkan penyaringan yang SAMA dengan barisnya —
     * kalau tidak, halaman kedua menjanjikan sesuatu yang tidak ada.
     */
    public function testTheTotalReflectsTheSameFilterAsTheRows(): void
    {
        $this->log('PRICE_CHANGED', 'main_pricelist', 1, null, null);
        $this->log('APPROVED', 'material_request', 2, null, null);
        $this->log('APPROVED', 'material_request', 3, null, null);

        $result = ServiceFactory::auditService()->search(['action' => 'APPROVED'], limit: 1);

        $this->assertCount(1, $result['rows'], 'Barisnya dibatasi.');
        $this->assertSame(2, $result['total'], 'Jumlahnya tidak boleh ikut dibatasi.');
    }

    /**
     * §149: pilihan penyaring diambil dari data, bukan dari daftar tetap.
     * Menawarkan aksi yang tidak pernah ada membuat orang mengira jejaknya
     * kosong padahal ia sedang menyaring sesuatu yang mustahil.
     */
    public function testFilterOptionsComeFromWhatWasActuallyRecorded(): void
    {
        $this->log('AUDTEST_ACTION', 'audtest_entity', 1, null, null);

        $options = ServiceFactory::auditService()->filterOptions();

        $this->assertContains('AUDTEST_ACTION', $options['actions']);
        $this->assertContains('audtest_entity', $options['entity_types']);
    }

    public function testASingleEntryCarriesItsBeforeAndAfterSnapshots(): void
    {
        $this->log('PRICE_CHANGED', 'main_pricelist', 1, ['price' => 1000], ['price' => 1200]);

        $id    = ServiceFactory::auditService()->search(['action' => 'PRICE_CHANGED'])['rows'][0]['id'];
        $entry = ServiceFactory::auditService()->find((int) $id);

        $this->assertSame(1000, $entry['before_data']['price']);
        $this->assertSame(1200, $entry['after_data']['price']);
        $this->assertArrayHasKey('price', $entry['changed_fields']);
    }

    // ---------------------------------------------------------------- layar

    /**
     * Kolom "Berubah" menampilkan NAMA kolomnya, bukan seluruh potret. Jejak
     * yang menuntut pembacanya membandingkan dua dokumen JSON akan berhenti
     * dibaca.
     */
    public function testTheListNamesTheChangedColumns(): void
    {
        $this->log('PRICE_CHANGED', 'main_pricelist', 1, ['price' => 1000], ['price' => 1200]);

        $html = $this->renderList();

        $this->assertStringContainsString('PRICE_CHANGED', $html);
        $this->assertStringContainsString('>price<', $html, 'Nama kolom yang berubah harus terbaca sekilas.');
    }

    /** §149: kosong dinyatakan artinya, bukan dibiarkan sebagai tabel hampa. */
    public function testAnEmptyTrailSaysWhatEmptyMeans(): void
    {
        $html = view('audit_logs/_list', ['rows' => [], 'total' => 0]);

        $this->assertStringContainsString('bukan bahwa perubahannya tidak terjadi', $html);
    }

    /** Nilai lama dan baru ditampilkan berdampingan, bukan sebagai dua JSON. */
    public function testTheEntryScreenShowsFromAndTo(): void
    {
        $this->log('PRICE_CHANGED', 'main_pricelist', 1, ['price' => 1000], ['price' => 1200]);

        $id    = ServiceFactory::auditService()->search(['action' => 'PRICE_CHANGED'])['rows'][0]['id'];
        $html  = view('audit_logs/_entry', ['entry' => ServiceFactory::auditService()->find((int) $id)]);

        $this->assertStringContainsString('Yang Berubah', $html);
        $this->assertStringContainsString('1000', $html);
        $this->assertStringContainsString('1200', $html);
    }

    // ----------------------------------------------------- §65: telusur rantai

    /**
     * §65 memintanya sebagai rantai yang dapat ditelusuri, dan §110 meminta
     * NOMOR dokumennya yang ditampilkan — bukan id internal.
     */
    public function testTheTraceTreeShowsDocumentNumbersAndLinksOnward(): void
    {
        ServiceFactory::documentReferenceService()->link(
            sourceType: DocumentType::TRANSACTION,
            sourceId: $this->transactionAId,
            targetType: DocumentType::TRANSACTION,
            targetId: $this->transactionBId,
            relationType: 'audtest_relation',
        );

        $trace = ServiceFactory::documentReferenceService()->trace(DocumentType::TRANSACTION, $this->transactionAId);
        $html  = view('audit_logs/_trace_tree', ['nodes' => $trace['downstream'], 'level' => 0]);

        $this->assertStringContainsString('AUDTEST-TX-B', $html, '§110: nomor dokumen, bukan id.');
        $this->assertStringContainsString('type=transaction&id=' . $this->transactionBId, $html);
        $this->assertStringContainsString('audtest_relation', $html);
    }

    /** Dokumen tanpa rujukan menghasilkan rantai kosong, bukan galat. */
    public function testADocumentWithoutReferencesTracesToNothing(): void
    {
        $trace = ServiceFactory::documentReferenceService()->trace(DocumentType::TRANSACTION, $this->transactionAId);

        $this->assertSame([], $trace['upstream']);
        $this->assertSame([], $trace['downstream']);
        $this->assertSame('AUDTEST-TX-A', $trace['root']['code']);
    }

    // ------------------------------------------------------------- bantuan

    private function renderList(): string
    {
        $result = ServiceFactory::auditService()->search(['entity_type' => 'main_pricelist']);

        return view('audit_logs/_list', ['rows' => $result['rows'], 'total' => $result['total']]);
    }

    /**
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    private function log(string $action, string $entityType, int $entityId, ?array $before, ?array $after): void
    {
        ServiceFactory::auditService()->record(
            action: $action,
            entityType: $entityType,
            entityId: $entityId,
            before: $before,
            after: $after,
            reason: 'AUDTEST',
            documentCode: 'AUDTEST-DOC',
            userId: $this->userId,
            subconId: $this->subconId,
        );
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('subcons')->insert([
            'code' => 'AUDTEST-SC', 'name' => 'AUDTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('roles')->insert([
            'name' => 'AUDTEST-ROLE', 'role_type' => 'QC',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->roleId = (int) $db->insertID();

        $db->table('users')->insert([
            'role_id'  => $this->roleId,
            'username' => 'AUDTEST-user',
            'email'    => 'audtest@example.test',
            'password' => 'x',
            'telp'     => '0',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->userId = (int) $db->insertID();

        foreach (['AUDTEST-TX-A', 'AUDTEST-TX-B'] as $code) {
            $db->table('transactions')->insert([
                'code' => $code, 'name_sj' => $code, 'subcon_id' => $this->subconId,
                'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
            ]);
            $ids[] = (int) $db->insertID();
        }
        [$this->transactionAId, $this->transactionBId] = $ids;
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE reason = 'AUDTEST' OR document_code = 'AUDTEST-DOC'");
        $db->query("DELETE FROM document_references WHERE source_document_code LIKE 'AUDTEST-%'
                       OR target_document_code LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM users WHERE username LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM roles WHERE name LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'AUDTEST-%'");
    }
}
