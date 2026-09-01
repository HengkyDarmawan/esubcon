<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Exceptions\BusinessRuleException;
use App\Services\AuditService;
use App\Services\DocumentFinalityService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §66, §69, §73, §125, §139.
 *
 * Dua hal yang diuji bersama karena memang saling menopang: jejak audit
 * menjawab *"siapa mengubah apa"*, dan penjaga finalitas memastikan ada hal-hal
 * yang memang tidak boleh diubah sejak awal.
 *
 * Jejak lama hanya menyimpan `user_id | action | table`, sehingga pertanyaan
 * yang paling sering diajukan saat ada selisih — *"siapa mengubah DLVMT000004,
 * dari berapa menjadi berapa?"* — tidak dapat dijawab sama sekali.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class AuditAndFinalityTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private AuditService $audit;
    private DocumentFinalityService $finality;

    private int $subconId;
    private int $transactionId;
    private int $draftDeliveryId;
    private int $confirmedDeliveryId;
    private int $openCheckupId;
    private int $finalCheckupId;
    private int $employeeId;
    private int $machineId;
    private int $productDetailId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->audit    = ServiceFactory::auditService();
        $this->finality = ServiceFactory::documentFinalityService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // -------------------------------------------------------- §69: jejaknya

    /**
     * Yang membedakan jejak ini dari yang lama: dokumen mana, dan nilai apa
     * yang berubah.
     */
    public function testRecordCapturesWhichDocumentAndWhatChanged(): void
    {
        $this->audit->recordDocument(
            action: 'UPDATE',
            type: DocumentType::DELIVERY_MATERIAL,
            documentId: $this->draftDeliveryId,
            before: ['status' => 'pending', 'qty' => 400],
            after: ['status' => 'confirm', 'qty' => 400],
            reason: 'Dikonfirmasi operator',
        );

        $history = $this->audit->historyFor(DocumentType::DELIVERY_MATERIAL->value, $this->draftDeliveryId);

        $this->assertCount(1, $history);
        $this->assertSame('UPDATE', $history[0]['action']);
        $this->assertSame('AUDTEST-DLV-DRAFT', $history[0]['document_code'], '§110: nomor dokumennya harus tercatat.');
        $this->assertSame('Dikonfirmasi operator', $history[0]['reason']);

        // assertEquals, bukan assertSame: JSONB PostgreSQL menyimpan kunci dalam
        // urutannya sendiri (panjang lalu bytewise), sehingga `to` bisa muncul
        // sebelum `from`. Yang berarti adalah isinya, bukan urutannya.
        $this->assertEquals(
            ['status' => ['from' => 'pending', 'to' => 'confirm']],
            $history[0]['changed_fields'],
            'Hanya kolom yang benar-benar berubah yang dicatat sebagai perubahan.',
        );
    }

    public function testUnchangedFieldsAreNotReportedAsChanges(): void
    {
        $diff = $this->audit->diff(
            ['qty' => '10', 'note' => 'a'],
            ['qty' => 10,   'note' => 'a'],
        );

        $this->assertSame([], $diff, "'10' dan 10 berasal dari kolom yang sama; itu bukan perubahan.");
    }

    public function testCreationAndDeletionAreDistinguishable(): void
    {
        $this->audit->record('CREATE', 'pricelist', 1, null, ['price' => 100]);
        $this->audit->record('DELETE', 'pricelist', 1, ['price' => 100], null);

        $history = $this->audit->historyFor('pricelist', 1);

        $this->assertCount(2, $history);
        $this->assertSame('DELETE', $history[0]['action']);
        $this->assertNull($history[0]['after_data'], 'Penghapusan tidak punya nilai sesudah.');
        $this->assertNull($history[1]['before_data'], 'Pembuatan tidak punya nilai sebelum.');
    }

    /** §125: jejak audit adalah tempat yang paling lama hidup — rahasia tidak boleh masuk. */
    public function testSecretsAreNeverStored(): void
    {
        $this->audit->record(
            action: 'UPDATE',
            entityType: 'user',
            entityId: 99,
            before: ['name' => 'A', 'password' => 'rahasia-lama'],
            after: ['name' => 'B', 'password' => 'rahasia-baru'],
        );

        $row = db_connect()->table('audit_logs')
            ->where('entity_type', 'user')->where('entity_id', 99)
            ->get()->getFirstRow('array');

        $this->assertStringNotContainsString('rahasia-lama', (string) $row['before_data']);
        $this->assertStringNotContainsString('rahasia-baru', (string) $row['after_data']);
        $this->assertStringContainsString('disunting', (string) $row['before_data']);
        $this->assertStringContainsString('"name"', (string) $row['after_data'], 'Kolom lain tetap tercatat.');
    }

    public function testHistoryIsNewestFirst(): void
    {
        $this->audit->record('CREATE', 'pricelist', 7, null, ['price' => 1]);
        $this->audit->record('UPDATE', 'pricelist', 7, ['price' => 1], ['price' => 2]);

        $history = $this->audit->historyFor('pricelist', 7);

        $this->assertSame('UPDATE', $history[0]['action']);
        $this->assertSame('CREATE', $history[1]['action']);
    }

    /** Audit yang menggagalkan pekerjaan akan mendorong orang mematikannya. */
    public function testFailureToRecordDoesNotThrow(): void
    {
        $this->audit->record('UPDATE', str_repeat('x', 500), 1, ['a' => 1], ['a' => 2]);

        $this->addToAssertionCount(1);
    }

    // ------------------------------------------------- §66: dokumen final

    public function testConfirmedDeliveryIsFinal(): void
    {
        $this->assertTrue($this->finality->isFinal(DocumentType::DELIVERY_MATERIAL, $this->confirmedDeliveryId));
        $this->assertFalse($this->finality->isFinal(DocumentType::DELIVERY_MATERIAL, $this->draftDeliveryId));
    }

    public function testFinalDocumentCannotBeEdited(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/sudah final dan tidak dapat diubah/');

        $this->finality->assertEditable(DocumentType::DELIVERY_MATERIAL, $this->confirmedDeliveryId);
    }

    public function testDraftDocumentRemainsEditable(): void
    {
        $this->finality->assertEditable(DocumentType::DELIVERY_MATERIAL, $this->draftDeliveryId);

        $this->addToAssertionCount(1);
    }

    /**
     * Inti temuan port ini: checkup ber-status 3 (QC final selesai, FG sudah
     * masuk persediaan) sebelumnya dapat dihapus begitu saja — dan FG-nya
     * TIDAK ikut dibatalkan, sehingga tertinggal stok yang tidak pernah
     * diproduksi.
     */
    public function testCompletedCheckupCannotBeDeleted(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak dapat dihapus/');

        $this->finality->assertDeletable(DocumentType::CHECKUP, $this->finalCheckupId);
    }

    public function testCheckupBeforeFinalQcMayStillBeDeleted(): void
    {
        $this->finality->assertDeletable(DocumentType::CHECKUP, $this->openCheckupId);

        $this->addToAssertionCount(1);
    }

    /** Pesannya menyebut nomor dokumennya, bukan id internal (§110). */
    public function testRefusalMessageNamesTheDocument(): void
    {
        try {
            $this->finality->assertEditable(DocumentType::DELIVERY_MATERIAL, $this->confirmedDeliveryId);
            $this->fail('Seharusnya ditolak.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('AUDTEST-DLV-CONFIRM', $e->getMessage());
            $this->assertStringContainsString('revisi atau pembatalan', $e->getMessage(), '§66: koreksi lewat revisi.');
        }
    }

    public function testUnknownDocumentIsNotTreatedAsFinal(): void
    {
        $this->assertFalse($this->finality->isFinal(DocumentType::DELIVERY_MATERIAL, 999999));
    }

    // ------------------------------------------------------------- bantuan

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('subcons')->insert([
            'code' => 'AUDTEST-SC', 'name' => 'AUDTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'AUDTEST-TX', 'name_sj' => 'AUDTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        foreach ([['AUDTEST-DLV-DRAFT', 'pending'], ['AUDTEST-DLV-CONFIRM', 'confirm']] as [$code, $status]) {
            $db->table('delivery_materials')->insert([
                'date' => date('Y-m-d'), 'code' => $code, 'status' => $status,
                'transaction_id' => $this->transactionId, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $deliveryIds[] = (int) $db->insertID();
        }
        [$this->draftDeliveryId, $this->confirmedDeliveryId] = $deliveryIds;

        // `checkups` mensyaratkan employee, machine, dan product — jadi ketiganya
        // ikut disiapkan, bukan diakali dengan nilai palsu.
        $db->table('employees')->insert([
            'code' => 'AUDTEST-EMP', 'name' => 'AUDTEST Employee', 'position' => 'Operator',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->employeeId = (int) $db->insertID();

        $db->table('machines')->insert([
            'code' => 'AUDTEST-MCH', 'name' => 'AUDTEST Machine',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->machineId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'AUDTEST-FG', 'name' => 'AUDTEST FG', 'category' => 'FG',
            'quantity' => 0, 'status' => '1', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $mainProductId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $mainProductId, 'subcon_id' => $this->subconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->productDetailId = (int) $db->insertID();

        foreach ([['AUDTEST-LOT-OPEN', 1], ['AUDTEST-LOT-FINAL', 3]] as [$lot, $status]) {
            $db->table('checkups')->insert([
                'date_fix' => date('Y-m-d'), 'date_use' => date('Y-m-d'),
                'employee_id' => $this->employeeId,
                'machine_id' => $this->machineId,
                'transaction_id' => $this->transactionId,
                'product_id' => $this->productDetailId,
                'total_production' => 100, 'total_ok1' => 98, 'total_ng1' => 2,
                'status' => $status, 'lot_produksi' => $lot,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $checkupIds[] = (int) $db->insertID();
        }
        [$this->openCheckupId, $this->finalCheckupId] = $checkupIds;
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE document_code LIKE 'AUDTEST-%' OR entity_type IN ('pricelist','user') OR entity_type LIKE 'xxx%'");
        $db->query("DELETE FROM checkups WHERE lot_produksi LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'AUDTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM machines WHERE code LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM employees WHERE code LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'AUDTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'AUDTEST-%'");
    }
}
