<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Exceptions\BusinessRuleException;
use App\Services\DocumentPdfService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §67, §90, §124.
 *
 * §67 meminta sidik jari SHA-256 supaya perubahan PDF dapat **dideteksi**.
 * Ketujuh generator memang menolak menimpa berkas yang ada — tetapi "tidak
 * ditimpa oleh aplikasi" bukan hal yang sama dengan "tidak berubah": berkas di
 * disk dapat diganti dari luar.
 *
 * Test terpenting di berkas ini karena itu justru yang MENGUBAH berkasnya, lalu
 * memastikan perubahannya tertangkap. Sidik jari yang tidak pernah diuji
 * terhadap perubahan sungguhan hanya memberi rasa aman.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class DocumentPdfServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private DocumentPdfService $pdfs;

    private int $subconId;
    private int $transactionId;
    private string $filePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->pdfs = ServiceFactory::documentPdfService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------------ §67: pencatatan

    public function testRecordStoresFingerprintAndMetadata(): void
    {
        $id = $this->record();

        $row = db_connect()->table('document_pdfs')->where('id', $id)->get()->getFirstRow('array');

        $this->assertSame(64, strlen((string) $row['sha256']), 'SHA-256 selalu 64 heksadesimal.');
        $this->assertSame(hash_file('sha256', $this->filePath), $row['sha256']);
        $this->assertSame('PDFTEST-TX', $row['document_code'], '§90: nomor dokumennya ikut tercatat.');
        $this->assertSame(1, (int) $row['revision']);
        $this->assertNotNull($row['generated_at']);
    }

    /** Menerbitkan ulang PDF yang identik bukan sebuah revisi. */
    public function testRecordingIdenticalContentTwiceDoesNotCreateARevision(): void
    {
        $first  = $this->record();
        $second = $this->record();

        $this->assertSame($first, $second);
        $this->assertSame(1, $this->recordCount());
    }

    /** Isi yang berbeda memang revisi baru — dan yang lama tetap tercatat. */
    public function testDifferentContentBecomesANewRevision(): void
    {
        $this->record();

        file_put_contents($this->filePath, 'ISI PDF YANG BERBEDA');
        $this->record();

        $this->assertSame(2, $this->recordCount(), 'Sidik jari lama tetap ada, sehingga dapat ditelusuri.');

        $history = $this->pdfs->historyFor(DocumentType::TRANSACTION, $this->transactionId);
        $this->assertSame(2, (int) $history[0]['revision']);
        $this->assertSame(1, (int) $history[1]['revision']);
    }

    public function testRecordingAMissingFileIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->pdfs->record(
            DocumentType::TRANSACTION,
            $this->transactionId,
            'pdftest',
            $this->filePath . '.tidak-ada',
        );
    }

    // ------------------------------------------------- §67/§124: deteksinya

    public function testVerifyPassesWhenFileIsUntouched(): void
    {
        $id = $this->record();

        $this->assertSame('OK', $this->pdfs->verify($id)['status']);
    }

    /**
     * Inti §67. Berkas diganti dari luar aplikasi — persis keadaan yang
     * "generate once, never overwrite" TIDAK dapat cegah.
     */
    public function testVerifyDetectsAFileChangedOutsideTheApplication(): void
    {
        $id = $this->record();

        file_put_contents($this->filePath, 'ISI YANG DIGANTI DIAM-DIAM');

        $result = $this->pdfs->verify($id);

        $this->assertSame('MODIFIED', $result['status']);
        $this->assertNotSame($result['expected'], $result['actual']);
    }

    /**
     * Berkas yang hilang bukan hal yang sama dengan berkas yang berubah —
     * penanganannya berbeda, jadi keadaannya juga dibedakan.
     */
    public function testMissingFileIsReportedSeparatelyFromModified(): void
    {
        $id = $this->record();

        unlink($this->filePath);

        $result = $this->pdfs->verify($id);

        $this->assertSame('MISSING', $result['status']);
        $this->assertNull($result['actual']);
    }

    public function testVerifyAllCoversEveryRecord(): void
    {
        $this->record();

        $mine = array_values(array_filter(
            $this->pdfs->verifyAll(),
            static fn (array $r): bool => $r['document_code'] === 'PDFTEST-TX',
        ));

        $this->assertCount(1, $mine);
        $this->assertSame('OK', $mine[0]['status']);
    }

    public function testVerifyingAnUnknownRecordIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->pdfs->verify(999999);
    }

    // ------------------------------------------------------------- bantuan

    private function record(): int
    {
        return $this->pdfs->record(
            DocumentType::TRANSACTION,
            $this->transactionId,
            'pdftest',
            $this->filePath,
        );
    }

    private function recordCount(): int
    {
        return db_connect()->table('document_pdfs')
            ->where('document_type', DocumentType::TRANSACTION->value)
            ->where('document_id', $this->transactionId)
            ->where('pdf_kind', 'pdftest')
            ->countAllResults();
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('subcons')->insert([
            'code' => 'PDFTEST-SC', 'name' => 'PDFTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'PDFTEST-TX', 'name_sj' => 'PDFTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        // Berkas ditaruh di bawah FCPATH karena catatan menyimpan jalur relatif
        // terhadapnya — supaya verifikasi menemukan berkas yang sama.
        $dir = FCPATH . 'files/pdftest/';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $this->filePath = $dir . 'pdftest_' . $this->transactionId . '.pdf';
        file_put_contents($this->filePath, '%PDF-1.4 isi contoh untuk pengujian');
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type = 'document_pdf'");
        $db->query("DELETE FROM document_pdfs WHERE document_code LIKE 'PDFTEST-%' OR pdf_kind = 'pdftest'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'PDFTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'PDFTEST-%'");

        if (isset($this->filePath) && is_file($this->filePath)) {
            unlink($this->filePath);
        }
    }
}
