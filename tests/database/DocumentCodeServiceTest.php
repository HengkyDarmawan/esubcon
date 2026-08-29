<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\NotFoundException;
use App\Services\DocumentCodeService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §62, §72 — temuan audit H-01.
 *
 * Enam generator nomor dokumen memakai pola "ambil baris terakhir + 1" atau
 * "hitung baris hari ini + 1", sehingga dua request bersamaan menerima nomor
 * yang sama, dan penghapusan dokumen membuat nomornya terpakai ulang.
 *
 * @internal
 */
final class DocumentCodeServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    /**
     * Migration TIDAK dijalankan otomatis oleh test.
     *
     * `FixCheckupPermissions` menyisipkan permission yang merujuk baris `menus`
     * hasil SEEDER, sehingga rangkaian migration tidak dapat berjalan sendiri di
     * database kosong — urutannya harus `migrate → seed → migrate`. Ini
     * keterbatasan nyata rangkaian migration jalur ini (§96) dan sudah dicatat
     * di laporan audit.
     *
     * Penyiapan sekali jalan untuk `subcon_b_test`:
     *
     *     php spark migrate && php spark db:seed DatabaseSeeder && php spark migrate
     *
     * (dengan `.env` sementara diarahkan ke database test tersebut)
     */
    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private DocumentCodeService $codes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clearCounters();
        $this->codes = new DocumentCodeService(service('logger'));
    }

    protected function tearDown(): void
    {
        $this->clearCounters();
        parent::tearDown();
    }

    // ------------------------------------------------------------ format nomor

    /**
     * §62 mengizinkan penamaan yang sudah mapan dipertahankan. Yang berubah
     * hanya cara nomor dihasilkan, bukan bentuknya.
     */
    public function testFormatsMatchExistingConventions(): void
    {
        $this->assertSame('DLVMT000001', $this->codes->next('delivery_material'));
        $this->assertSame('DLVFG00001', $this->codes->next('delivery_product'), 'DLVFG memakai 5 digit, bukan 6.');
        $this->assertSame('RTR000001', $this->codes->next('retur'));
        $this->assertSame('PO-' . date('Ym') . '-0001', $this->codes->next('purchase_order'));
        $this->assertSame('MO-' . date('Ymd') . '-0001', $this->codes->next('material_order'));
        $this->assertSame('MR-' . date('Ymd') . '-0001', $this->codes->next('material_receipt'));
    }

    public function testNumbersIncrementSequentially(): void
    {
        $this->assertSame('DLVMT000001', $this->codes->next('delivery_material'));
        $this->assertSame('DLVMT000002', $this->codes->next('delivery_material'));
        $this->assertSame('DLVMT000003', $this->codes->next('delivery_material'));
    }

    public function testCountersAreIsolatedPerDocumentType(): void
    {
        $this->codes->next('delivery_material');
        $this->codes->next('delivery_material');

        $this->assertSame('RTR000001', $this->codes->next('retur'), 'Retur tidak boleh ikut naik.');
        $this->assertSame('DLVMT000003', $this->codes->next('delivery_material'));
    }

    public function testPeriodScopedCountersResetPerPeriod(): void
    {
        $this->assertSame('MO-20260101-0001', $this->codes->next('material_order', '2026-01-01'));
        $this->assertSame('MO-20260101-0002', $this->codes->next('material_order', '2026-01-01'));

        $this->assertSame('MO-20260102-0001', $this->codes->next('material_order', '2026-01-02'), 'Hari baru mulai dari 1.');

        $this->assertSame('MO-20260101-0003', $this->codes->next('material_order', '2026-01-01'), 'Penghitung tiap hari terpisah.');
    }

    public function testMonthlyPeriodForPurchaseOrder(): void
    {
        $this->assertSame('PO-202601-0001', $this->codes->next('purchase_order', '2026-01-15'));
        $this->assertSame('PO-202601-0002', $this->codes->next('purchase_order', '2026-01-31'));
        $this->assertSame('PO-202602-0001', $this->codes->next('purchase_order', '2026-02-01'), 'Bulan baru mulai dari 1.');
    }

    public function testSequenceNeverResetsForUnperiodisedTypes(): void
    {
        $this->codes->next('retur', '2026-01-01');

        $this->assertSame('RTR000002', $this->codes->next('retur', '2027-06-15'), 'Nomor retur tidak reset per tahun.');
    }

    // ------------------------------------------------------ inti temuan H-01

    /**
     * Pola lama `countAllResults() + 1` membuat nomor TERPAKAI ULANG setelah ada
     * dokumen yang dihapus, sehingga dua dokumen berbeda dapat berbagi nomor.
     */
    public function testNumbersAreNotReusedAfterDocumentsAreDeleted(): void
    {
        $first  = $this->codes->next('material_receipt');
        $second = $this->codes->next('material_receipt');

        db_connect()->query('DELETE FROM material_receipts WHERE receipt_number IN (?, ?)', [$first, $second]);

        $third = $this->codes->next('material_receipt');

        $this->assertNotSame($first, $third);
        $this->assertNotSame($second, $third);
        $this->assertSame('MR-' . date('Ymd') . '-0003', $third, 'Penomoran lanjut, bukan mengulang.');
    }

    /**
     * Inti H-01: setiap pemanggilan wajib menghasilkan nomor berbeda.
     */
    public function testEveryCallYieldsADistinctNumber(): void
    {
        $issued = [];
        for ($i = 0; $i < 50; $i++) {
            $issued[] = $this->codes->next('delivery_material');
        }

        $this->assertCount(50, array_unique($issued), 'Tidak boleh ada nomor kembar.');
        $this->assertSame('DLVMT000050', end($issued));
    }

    /**
     * Penghitung berada di satu baris database, bukan di dalam instance PHP.
     * Dua instance — seperti dua request — harus berbagi urutan.
     */
    public function testSeparateServiceInstancesShareTheSameCounter(): void
    {
        $a = new DocumentCodeService(service('logger'));
        $b = new DocumentCodeService(service('logger'));

        $this->assertSame('DLVMT000001', $a->next('delivery_material'));
        $this->assertSame('DLVMT000002', $b->next('delivery_material'), 'Instance kedua melanjutkan, bukan mengulang.');
        $this->assertSame('DLVMT000003', $a->next('delivery_material'));
    }

    public function testCounterAdvancesExactlyOncePerCall(): void
    {
        $this->assertSame(0, $this->codes->peek('delivery_material'));

        $this->codes->next('delivery_material');
        $this->assertSame(1, $this->codes->peek('delivery_material'));

        $this->codes->next('delivery_material');
        $this->assertSame(2, $this->codes->peek('delivery_material'));
    }

    public function testPeekDoesNotConsumeANumber(): void
    {
        $this->codes->next('delivery_material');

        $this->codes->peek('delivery_material');
        $this->codes->peek('delivery_material');

        $this->assertSame('DLVMT000002', $this->codes->next('delivery_material'));
    }

    // ---------------------------------------------------------------- penolakan

    public function testUnknownDocumentTypeThrows(): void
    {
        $this->expectException(NotFoundException::class);

        $this->codes->next('tidak_terdaftar');
    }

    public function testInvalidDateThrows(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->codes->next('material_order', 'bukan-tanggal');
    }

    /**
     * §62: nomor dokumen tidak boleh ditulis dua kali. Ditegakkan database,
     * bukan hanya oleh service.
     */
    public function testDatabaseRejectsDuplicateCounterRow(): void
    {
        $this->expectException(\Throwable::class);

        $db = db_connect();
        $db->table('document_counters')->insert(['doc_type' => 'dupe_test', 'period' => '', 'last_number' => 1]);
        $db->table('document_counters')->insert(['doc_type' => 'dupe_test', 'period' => '', 'last_number' => 1]);
    }

    // ---------------------------------------------- integrasi lewat model

    /**
     * Model harus memakai service, bukan menomori sendiri.
     */
    public function testModelInsertUsesTheService(): void
    {
        $model = new \App\Models\ReturModel();

        $first  = $model->insert(['code' => null] + $this->returPayload());
        $second = $model->insert(['code' => null] + $this->returPayload());

        $this->assertSame('RTR000001', $model->find($first)['code']);
        $this->assertSame('RTR000002', $model->find($second)['code']);
    }

    /**
     * Kode yang diberikan pemanggil tidak boleh ditimpa, dan tidak boleh
     * menghabiskan nomor dari penghitung.
     */
    public function testExplicitCodeIsPreservedAndConsumesNoNumber(): void
    {
        $model = new \App\Models\ReturModel();

        $id = $model->insert(['code' => 'DOCTEST-MANUAL'] + $this->returPayload());

        $this->assertSame('DOCTEST-MANUAL', $model->find($id)['code']);
        $this->assertSame(0, $this->codes->peek('retur'), 'Kode manual tidak menghabiskan nomor.');
    }

    // ------------------------------------------------------------------ bantu

    /**
     * Kolom minimal sebuah retur, di luar `code`.
     *
     * @return array<string, mixed>
     */
    private function returPayload(): array
    {
        $db = db_connect();

        $transaction = $db->table('transactions')->select('id')->limit(1)->get()->getFirstRow('array');
        $this->assertNotNull($transaction, 'Fixture seeder harus menyediakan minimal satu transaksi.');

        return [
            'transaction_id' => (int) $transaction['id'],
            'date'           => date('Y-m-d'),
            'retur_type'     => 'transaction',
            'status'         => 'pending',
        ];
    }

    private function clearCounters(): void
    {
        $db = db_connect();

        $db->query('DELETE FROM document_counters');
        $db->query("DELETE FROM returs WHERE code LIKE 'RTR%' OR code LIKE 'DOCTEST-%'");
        $db->query("DELETE FROM material_receipts WHERE receipt_number LIKE 'MR-%'");
    }
}
