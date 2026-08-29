<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Enums\ReturDirection;
use App\Enums\StockCondition;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §37, §64, §67.
 *
 * Sebelum ini `PdfController` hanya men-*stream* halaman retur: berkasnya tidak
 * pernah tersimpan, dan karena tidak tersimpan ia juga tidak bersidik jari.
 * Surat jalan yang dicetak hari ini karena itu tidak dapat dibuktikan sama
 * dengan yang dicetak kemarin untuk retur yang sama.
 *
 * Yang dikunci di sini bukan tampilannya, melainkan tiga hal yang menentukan
 * apakah dokumennya dapat dipertanggungjawabkan:
 *
 *   - berkasnya benar-benar tersimpan dan tercatat sidik jarinya;
 *   - menerbitkannya ulang TIDAK menimpa yang sudah ada — PDF adalah potret;
 *   - isinya memuat transaksi asal SETIAP baris (§64), dan pada bukti terima,
 *     qty diterima yang sebenarnya (§37).
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class ReturPdfServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $mainSubconId;
    private int $subconId;
    private int $productId;
    private int $unitId;
    private int $transactionA;
    private int $transactionB;
    private int $returId;
    private ?int $previousMainId = null;

    /** @var list<string> */
    private array $written = [];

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

    // ------------------------------------------------------- §67: tersimpan

    public function testSuratJalanIsWrittenAndFingerprinted(): void
    {
        $path = $this->writeSj();

        $this->assertFileExists($path);

        $row = db_connect()->table('document_pdfs')
            ->where('document_type', DocumentType::RETUR->value)
            ->where('document_id', $this->returId)
            ->where('pdf_kind', 'retur_sj')
            ->get()->getFirstRow('array');

        $this->assertNotNull($row, 'Surat jalan retur terbit tanpa sidik jari.');
        $this->assertSame(hash_file('sha256', $path), $row['sha256']);
    }

    /**
     * PDF adalah potret permanen: menerbitkannya ulang tidak boleh mengubah
     * berkas yang sudah dipegang orang lain.
     */
    public function testRegeneratingDoesNotOverwriteTheExistingFile(): void
    {
        $path = $this->writeSj();
        $hash = hash_file('sha256', $path);

        $this->assertSame($path, $this->writeSj());
        $this->assertSame($hash, hash_file('sha256', $path));
    }

    public function testGoodsReceiptIsWrittenAndFingerprinted(): void
    {
        $this->confirmRetur('8');
        $path = $this->writeGr();

        $this->assertFileExists($path);

        $row = db_connect()->table('document_pdfs')
            ->where('document_type', DocumentType::RETUR->value)
            ->where('document_id', $this->returId)
            ->where('pdf_kind', 'retur_gr')
            ->get()->getFirstRow('array');

        $this->assertNotNull($row, 'Bukti terima retur terbit tanpa sidik jari.');
        $this->assertSame(hash_file('sha256', $path), $row['sha256']);
    }

    /**
     * §67: berkas yang diganti dari luar aplikasi harus tertangkap. Sidik jari
     * yang tidak pernah diuji terhadap perubahan sungguhan hanya memberi rasa
     * aman.
     */
    public function testAFileChangedOutsideTheApplicationIsDetected(): void
    {
        $path = $this->writeSj();

        file_put_contents($path, 'ISI YANG DIGANTI DIAM-DIAM');

        $mine = array_values(array_filter(
            ServiceFactory::documentPdfService()->verifyAll(),
            fn (array $r): bool => $r['document_code'] === $this->returCode(),
        ));

        $this->assertNotSame([], $mine);
        $this->assertSame('MODIFIED', $mine[0]['status']);
    }

    // ------------------------------------------------------------ isinya

    /**
     * §64: satu retur memuat barang dari beberapa transaksi, dan surat jalannya
     * harus menyebut asal SETIAP baris. Menyebut satu saja — bentuk lamanya —
     * membuat penerima tidak dapat mencocokkan barang dengan pesanannya.
     */
    public function testSuratJalanNamesTheSourceTransactionOfEveryLine(): void
    {
        $html = $this->renderSj();

        $this->assertStringContainsString('RTRPDF-TX1', $html);
        $this->assertStringContainsString('RTRPDF-TX2', $html);
    }

    public function testSuratJalanNamesBothParties(): void
    {
        $html = $this->renderSj();

        $this->assertStringContainsString('RTRPDF IRC', $html);
        $this->assertStringContainsString('RTRPDF Subcon', $html);
    }

    /**
     * §37: bukti terima menyatakan apa yang benar-benar DITERIMA. Keduanya
     * ditampilkan berdampingan justru supaya selisihnya terlihat — selisih yang
     * hanya tersimpan di ledger tidak pernah dibaca siapa pun.
     */
    public function testGoodsReceiptShowsSentAndReceivedSideBySide(): void
    {
        $this->confirmRetur('6');

        $html = $this->renderGr();

        $this->assertStringContainsString('DIKIRIM', $html);
        $this->assertStringContainsString('DITERIMA', $html);
        $this->assertStringContainsString('6,00', $html, 'Qty diterima tidak tercetak.');
    }

    // ------------------------------------------------------------- bantuan

    private function writeSj(): string
    {
        $path = ServiceFactory::returSjPdfService()->saveToFile($this->returId);
        $this->written[] = $path;

        return $path;
    }

    private function writeGr(): string
    {
        $path = ServiceFactory::returGrPdfService()->saveToFile($this->returId);
        $this->written[] = $path;

        return $path;
    }

    private function renderSj(): string
    {
        return $this->renderTemplate('pdf/sj_retur');
    }

    private function renderGr(): string
    {
        return $this->renderTemplate('pdf/po_gr_retur');
    }

    /**
     * Templatenya dirender langsung, bukan lewat Dompdf: yang sedang diuji
     * adalah ISI halamannya, dan membacanya dari PDF biner hanya menambah satu
     * lapisan yang dapat gagal karena hal lain.
     */
    private function renderTemplate(string $view): string
    {
        $retur = ServiceFactory::returService()->find($this->returId);
        $db    = db_connect();

        return view($view, [
            'retur'      => $retur,
            'pengirim'   => $db->table('subcons')->where('id', $retur['from_subcon_id'])->get()->getFirstRow('array'),
            'penerima'   => $db->table('subcons')->where('id', $retur['to_subcon_id'])->get()->getFirstRow('array'),
            'judul_arah' => ReturDirection::from((string) $retur['direction'])->label(),
        ]);
    }

    private function confirmRetur(string $received): void
    {
        $details  = ServiceFactory::returService()->find($this->returId)['details'];
        $qtyByRow = [];

        foreach ($details as $i => $detail) {
            // Baris pertama diterima sebagian; sisanya diterima penuh, supaya
            // dokumennya memuat kedua keadaan sekaligus.
            $qtyByRow[(int) $detail['id']] = $i === 0 ? $received : $detail['qty'];
        }

        ServiceFactory::returService()->confirm($this->returId, $qtyByRow);
    }

    private function returCode(): string
    {
        return (string) ServiceFactory::returService()->find($this->returId)['code'];
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'RTRPDF-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'RTRPDF-IRC', 'name' => 'RTRPDF IRC', 'main' => 1,
            'address' => 'Jl. IRC No. 1', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'RTRPDF-SC', 'name' => 'RTRPDF Subcon',
            'address' => 'Jl. Subcon No. 2', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'RTRPDF-P', 'name' => 'RTRPDF Product', 'category' => 'FG',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->productId = (int) $db->insertID();

        foreach (['RTRPDF-TX1', 'RTRPDF-TX2'] as $code) {
            $db->table('transactions')->insert([
                'code' => $code, 'name_sj' => $code, 'subcon_id' => $this->subconId,
                'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
            ]);
            $txIds[] = (int) $db->insertID();
        }
        [$this->transactionA, $this->transactionB] = $txIds;

        ServiceFactory::inventoryService()->post(
            subconId: $this->mainSubconId,
            mainProductId: $this->productId,
            type: InventoryMovementType::OPENING_BALANCE,
            baseQty: '20',
            condition: StockCondition::QUARANTINE,
        );

        $this->returId = ServiceFactory::returService()->create(
            direction: ReturDirection::FG_TO_SUBCON,
            fromSubconId: $this->mainSubconId,
            toSubconId: $this->subconId,
            lines: [
                [
                    'main_product_id' => $this->productId,
                    'qty'             => '10',
                    'transaction_id'  => $this->transactionA,
                    'unit_id'         => $this->unitId,
                    'condition_out'   => StockCondition::QUARANTINE,
                    'reason'          => 'Jahitan tidak sesuai standar',
                ],
                [
                    'main_product_id' => $this->productId,
                    'qty'             => '4',
                    'transaction_id'  => $this->transactionB,
                    'unit_id'         => $this->unitId,
                    'condition_out'   => StockCondition::QUARANTINE,
                    'reason'          => 'Warna berbeda',
                ],
            ],
            notes: 'Retur pengujian',
        );
    }

    private function clearFixtures(): void
    {
        foreach ($this->written as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->written = [];

        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type IN ('retur', 'document_pdf')");
        $db->query("DELETE FROM document_pdfs WHERE pdf_kind IN ('retur_sj', 'retur_gr')
                      AND document_id IN (SELECT id FROM returs WHERE from_subcon_id IN
                          (SELECT id FROM subcons WHERE code LIKE 'RTRPDF-%'))");
        $db->query("DELETE FROM document_references WHERE target_document_type = 'retur'
                      AND target_document_id IN (SELECT id FROM returs WHERE from_subcon_id IN
                          (SELECT id FROM subcons WHERE code LIKE 'RTRPDF-%'))");
        $db->query("DELETE FROM retur_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'RTRPDF-%')");
        $db->query("DELETE FROM returs WHERE from_subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'RTRPDF-%')
                       OR to_subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'RTRPDF-%')");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'RTRPDF-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'RTRPDF-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'RTRPDF-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'RTRPDF-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'RTRPDF-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'RTRPDF-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
