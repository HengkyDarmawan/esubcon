<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Exceptions\BusinessRuleException;
use App\Services\ScheduleLifecycleService;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §19, §63, §64, §66, §73 — port 36.
 *
 * §73 menyatakannya langsung: dokumen bisnis transaksional pada dasarnya TIDAK
 * dihapus secara fisik. Sampai port 36 `deleteTransaction()` menghapus header
 * dan detail begitu saja, tanpa satu pun pemeriksaan.
 *
 * Akibatnya lebih jauh daripada meninggalkan baris menggantung.
 * `delivery_materials.transaction_id` dan `delivery_products.transaction_id`
 * ber-`ON DELETE CASCADE`, sehingga menghapus satu schedule ikut MELENYAPKAN
 * surat jalannya — dokumen final, sebagian sudah dikonfirmasi, stoknya sudah
 * bergerak. Mutasi persediaannya tetap ada, menunjuk ke dokumen yang hilang.
 *
 * Yang dikunci di berkas ini adalah keduanya: penjagaan di service, dan
 * penjagaan di database bagi jalur yang tidak melewati service.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class ScheduleDeletionTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private ScheduleLifecycleService $lifecycle;

    private int $subconId;
    private int $transactionId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->lifecycle = ServiceFactory::scheduleLifecycleService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ----------------------------------------------- schedule yang masih bersih

    public function testAScheduleWithNothingDownstreamReportsNoDownstream(): void
    {
        $this->assertSame([], $this->lifecycle->downstreamOf($this->transactionId));
    }

    public function testAScheduleWithNothingDownstreamMayStillBeDeleted(): void
    {
        // §19 menyisakan satu jalan bagi kekeliruan administratif murni:
        // schedule yang belum menurunkan apa pun. Penjagaannya tidak boleh
        // menutup itu, kalau tidak salah-impor tidak dapat dibereskan.
        $this->lifecycle->assertHardDeletable($this->transactionId);

        $this->addToAssertionCount(1);
    }

    /**
     * Setiap baris daftar hilir menunjuk ke tabel DAN kolom yang benar-benar ada.
     *
     * Test ini lahir dari kekeliruan nyata: `material_requests` sempat masuk
     * daftar dengan kolom `transaction_id` yang tidak pernah ada di sana — §29
     * menyimpan kaitannya di tabel alokasi, karena satu permintaan boleh
     * menggabungkan beberapa schedule. Tanpa test ini, nama kolom yang keliru
     * baru ketahuan sebagai galat SQL mentah tepat saat penghapusan dijalankan,
     * yaitu saat penjagaannya justru paling dibutuhkan.
     */
    public function testEveryDownstreamEntryPointsAtSomethingThatExists(): void
    {
        $reflection = new \ReflectionClass(ScheduleLifecycleService::class);
        $downstream = $reflection->getConstant('DOWNSTREAM');

        $this->assertIsArray($downstream);
        $this->assertNotEmpty($downstream);

        $db = db_connect();
        foreach ($downstream as $rel) {
            $this->assertTrue(
                $db->tableExists($rel['table']),
                "Tabel {$rel['table']} tidak ada.",
            );
            $this->assertTrue(
                $db->fieldExists($rel['column'], $rel['table']),
                "Kolom {$rel['table']}.{$rel['column']} tidak ada.",
            );
        }
    }

    // ------------------------------------------------ begitu ada hilirnya

    public function testADeliveryNoteBlocksTheDeletion(): void
    {
        $this->insertDeliveryMaterial('SDTEST-DLV');

        $downstream = $this->lifecycle->downstreamOf($this->transactionId);
        $this->assertArrayHasKey('surat jalan material', $downstream);

        $this->expectException(BusinessRuleException::class);
        $this->lifecycle->assertHardDeletable($this->transactionId);
    }

    public function testProductionBlocksTheDeletion(): void
    {
        $this->insertCheckup();

        $this->expectException(BusinessRuleException::class);
        $this->lifecycle->assertHardDeletable($this->transactionId);
    }

    /**
     * Rantai referensi ikut menjaga, dan itu penting: sebagian hubungan hanya
     * tercatat di sana dan tidak punya kolom sendiri (§64).
     */
    public function testADocumentReferenceAloneBlocksTheDeletion(): void
    {
        db_connect()->table('document_references')->insert([
            'source_document_type' => DocumentType::TRANSACTION->value,
            'source_document_id'   => $this->transactionId,
            'source_document_code' => 'SDTEST-SCH',
            'target_document_type' => DocumentType::CHECKUP->value,
            'target_document_id'   => 987654,
            'relation_type'        => 'derived_from',
            'created_at'           => date('Y-m-d H:i:s'),
        ]);

        $downstream = $this->lifecycle->downstreamOf($this->transactionId);
        $this->assertArrayHasKey('rantai referensi dokumen', $downstream);

        $this->expectException(BusinessRuleException::class);
        $this->lifecycle->assertHardDeletable($this->transactionId);
    }

    /** Pesannya menyebut apa yang menghalangi, bukan sekadar "tidak boleh" (§107). */
    public function testTheRefusalNamesWhatIsInTheWay(): void
    {
        $this->insertDeliveryMaterial('SDTEST-DLV2');

        try {
            $this->lifecycle->assertHardDeletable($this->transactionId);
            $this->fail('Penghapusan seharusnya ditolak.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('SDTEST-SCH', $e->getMessage());
            $this->assertStringContainsString('surat jalan material', $e->getMessage());
            // Menyebut jalan keluarnya, bukan hanya melarang.
            $this->assertStringContainsString('Batalkan', $e->getMessage());
        }
    }

    // --------------------------------------------- penjagaan di database

    /**
     * Lapis kedua: jalur yang TIDAK melewati service pun ditolak.
     *
     * Sebelum port 36 pernyataan ini akan berhasil — dan diam-diam ikut
     * menghapus surat jalannya lewat `ON DELETE CASCADE`.
     */
    public function testTheDatabaseItselfRefusesToCascadeAwayADeliveryNote(): void
    {
        $this->insertDeliveryMaterial('SDTEST-DLV3');

        $this->expectException(DatabaseException::class);
        db_connect()->query('DELETE FROM transactions WHERE id = ?', [$this->transactionId]);
    }

    /** Dan surat jalannya memang masih ada setelah percobaan itu gagal. */
    public function testTheDeliveryNoteSurvivesTheAttempt(): void
    {
        $this->insertDeliveryMaterial('SDTEST-DLV4');

        try {
            db_connect()->query('DELETE FROM transactions WHERE id = ?', [$this->transactionId]);
        } catch (DatabaseException) {
            // yang diharapkan
        }

        $still = db_connect()->table('delivery_materials')
            ->where('code', 'SDTEST-DLV4')
            ->countAllResults();

        $this->assertSame(1, $still, 'Surat jalan final ikut lenyap bersama schedule-nya.');
    }

    // ------------------------------------------------- references:validate

    /**
     * Rujukan menggantung memang terdeteksi.
     *
     * Baris ini menunjuk ke checkup yang tidak pernah ada — persis bentuk yang
     * ditinggalkan penghapusan sebelum port 36.
     */
    public function testDanglingReferencesAreDetectable(): void
    {
        $db = db_connect();

        $db->table('document_references')->insert([
            'source_document_type' => DocumentType::TRANSACTION->value,
            'source_document_id'   => $this->transactionId,
            'target_document_type' => DocumentType::CHECKUP->value,
            'target_document_id'   => 987654,
            'relation_type'        => 'derived_from',
            'created_at'           => date('Y-m-d H:i:s'),
        ]);

        $dangling = $db->query(
            "SELECT COUNT(*) AS n FROM document_references dr
             WHERE dr.target_document_type = 'checkup'
               AND NOT EXISTS (SELECT 1 FROM checkups c WHERE c.id = dr.target_document_id)"
        )->getFirstRow('array')['n'];

        $this->assertGreaterThan(0, (int) $dangling, 'Rujukan menggantung tidak terdeteksi.');
    }

    // ------------------------------------------------------------- fixtures

    private function insertDeliveryMaterial(string $code): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_materials')->insert([
            'code'           => $code,
            'date'           => '2026-08-01',
            'transaction_id' => $this->transactionId,
            'status'         => 'pending',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        return (int) $db->insertID();
    }

    private function insertCheckup(): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('checkups')->insert([
            'transaction_id'   => $this->transactionId,
            'employee_id'      => 1,
            'machine_id'       => 1,
            'product_id'       => 1,
            'total_production' => 10,
            'status'           => 1,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('subcons')->insert([
            'code' => 'SDTEST-SC', 'name' => 'SDTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code'       => 'SDTEST-SCH',
            'name_sj'    => '0',
            'date'       => '2026-08-01',
            'subcon_id'  => $this->subconId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $ids = $db->query("SELECT id FROM transactions WHERE code LIKE 'SDTEST-%'")->getResultArray();
        $ids = array_column($ids, 'id');

        if ($ids !== []) {
            $list = implode(',', array_map('intval', $ids));
            $db->query("DELETE FROM document_references WHERE source_document_type = 'transaction' AND source_document_id IN ({$list})");
            $db->query("DELETE FROM checkups WHERE transaction_id IN ({$list})");
            $db->query("DELETE FROM delivery_materials WHERE transaction_id IN ({$list})");
        }

        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'SDTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'SDTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'SDTEST-%'");
    }
}
