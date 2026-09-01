<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\DocumentType;
use App\Enums\MaterialRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Services\MaterialRequestService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §28, §29, §30, §33, §63, §70.
 *
 * Contoh kanonik §33 dijadikan test langsung:
 *
 *     Subcon meminta  :  2 KG
 *     IRC menyetujui  : 10 KG   (karena MOQ)
 *
 * dan yang paling menentukan: `requested_qty` TIDAK BOLEH berubah. Itu
 * satu-satunya bukti bahwa MOQ memang mengubah sesuatu — begitu ditimpa,
 * alasan kenapa PO senilai 10 KG hilang selamanya.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class MaterialRequestServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private MaterialRequestService $requests;

    private int $subconId;
    private int $unitId;
    private int $materialId;
    private int $otherMaterialId;
    /** @var list<int> */
    private array $txIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->requests = ServiceFactory::materialRequestService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------------ §28: permintaan

    public function testRequestStartsAsDraftWithGeneratedCode(): void
    {
        $id      = $this->createRequest('2');
        $request = $this->requests->detail($id);

        $this->assertSame(MaterialRequestStatus::DRAFT->value, $request['status']);
        $this->assertStringStartsWith('MRQ-', $request['code'], '§62: nomor dokumen dihasilkan server.');
        $this->assertCount(1, $request['items']);
    }

    public function testEmptyRequestIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->requests->create($this->subconId, []);
    }

    public function testZeroQuantityIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->createRequest('0');
    }

    /** §28: sistem menyarankan, pengguna boleh mengubah — keduanya tersimpan. */
    public function testRecommendationAndActualRequestAreBothKept(): void
    {
        $id = $this->requests->create($this->subconId, [[
            'material_id'     => $this->materialId,
            'recommended_qty' => '5',
            'requested_qty'   => '8',
            'unit_id'         => $this->unitId,
        ]]);

        $item = $this->requests->detail($id)['items'][0];

        $this->assertSame(0, bccomp('5', $item['recommended_qty'], 6));
        $this->assertSame(0, bccomp('8', $item['requested_qty'], 6));
    }

    // -------------------------------------------------------- §33: MOQ

    /**
     * Contoh kanonik §33, dan intinya: yang diminta TIDAK ditimpa.
     */
    public function testMoqApprovalKeepsTheOriginalRequestedQuantity(): void
    {
        $id     = $this->createRequest('2');
        $itemId = (int) $this->requests->detail($id)['items'][0]['id'];

        $this->requests->submit($id);
        $this->requests->approve($id, [$itemId => ['qty' => '10', 'reason' => 'MOQ']]);

        $item = $this->requests->detail($id)['items'][0];

        $this->assertSame(0, bccomp('2', $item['requested_qty'], 6), '§33: kuantitas yang diminta tidak boleh ditimpa.');
        $this->assertSame(0, bccomp('10', $item['approved_qty'], 6));
        $this->assertSame('MOQ', $item['adjustment_reason']);
        $this->assertSame(0, bccomp('8', $item['moq_difference'], 6), 'Selisihnya harus dapat dibaca langsung.');
    }

    /**
     * Perbedaan tanpa alasan membuat MOQ tidak dapat dibedakan dari salah ketik.
     */
    public function testApprovingADifferentQuantityWithoutReasonIsRejected(): void
    {
        $id     = $this->createRequest('2');
        $itemId = (int) $this->requests->detail($id)['items'][0]['id'];

        $this->requests->submit($id);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/Sebutkan alasannya/');

        $this->requests->approve($id, [$itemId => ['qty' => '10']]);
    }

    public function testApprovingTheSameQuantityNeedsNoReason(): void
    {
        $id = $this->createRequest('2');
        $this->requests->submit($id);
        $this->requests->approve($id);

        $item = $this->requests->detail($id)['items'][0];

        $this->assertSame(0, bccomp('2', $item['approved_qty'], 6), 'Baris yang tidak disebut disetujui apa adanya.');
        $this->assertSame(0, bccomp('0', $item['moq_difference'], 6));
    }

    /** §33 juga berlaku ke arah sebaliknya: IRC boleh menyetujui lebih sedikit. */
    public function testApprovalMayBeLessThanRequested(): void
    {
        $id     = $this->createRequest('10');
        $itemId = (int) $this->requests->detail($id)['items'][0]['id'];

        $this->requests->submit($id);
        $this->requests->approve($id, [$itemId => ['qty' => '4', 'reason' => 'Stok IRC terbatas']]);

        $item = $this->requests->detail($id)['items'][0];

        $this->assertSame(0, bccomp('10', $item['requested_qty'], 6));
        $this->assertSame(0, bccomp('-6', $item['moq_difference'], 6));
    }

    public function testNegativeApprovalIsRejected(): void
    {
        $id     = $this->createRequest('2');
        $itemId = (int) $this->requests->detail($id)['items'][0]['id'];

        $this->requests->submit($id);

        $this->expectException(BusinessRuleException::class);

        $this->requests->approve($id, [$itemId => ['qty' => '-1', 'reason' => 'salah']]);
    }

    // ------------------------------------------- §29/§30: gabungan & asalnya

    /**
     * §29: satu baris permintaan boleh menggabung kebutuhan beberapa schedule,
     * tetapi asalnya harus tetap tertelusur.
     */
    public function testOneItemMayCombineSeveralSchedules(): void
    {
        $id = $this->requests->create($this->subconId, [[
            'material_id'   => $this->materialId,
            'requested_qty' => '6',
            'unit_id'       => $this->unitId,
            'allocations'   => [
                $this->txIds[0] => '2',
                $this->txIds[1] => '3',
                $this->txIds[2] => '1',
            ],
        ]]);

        $item        = $this->requests->detail($id)['items'][0];
        $allocations = $item['allocations'];

        $this->assertCount(3, $allocations, 'Ketiga schedule asalnya harus tetap terbaca (§29).');

        $total = '0';
        foreach ($allocations as $allocation) {
            $total = bcadd($total, $allocation['qty'], 6);
        }
        $this->assertSame(0, bccomp('6', $total, 6));

        $codes = array_column($allocations, 'code');
        sort($codes);
        $this->assertSame(['MRQTEST-TX-1', 'MRQTEST-TX-2', 'MRQTEST-TX-3'], $codes, '§110: nomornya, bukan id.');
    }

    /**
     * §30: alokasi menjawab "kenapa diminta", BUKAN mengunci stok. Karena itu
     * ia hanya dicatat — tidak ada reservasi yang dibuat dari sini.
     */
    public function testAllocationDoesNotReserveStock(): void
    {
        $id = $this->requests->create($this->subconId, [[
            'material_id'   => $this->materialId,
            'requested_qty' => '6',
            'allocations'   => [$this->txIds[0] => '6'],
        ]]);

        $reservations = db_connect()->table('stock_reservations')
            ->where('transaction_id', $this->txIds[0])
            ->countAllResults();

        $this->assertSame(0, $reservations, 'Referensi bukan penguncian stok (§30).');
        $this->assertNotNull($id);
    }

    /** §38: Other Material ditambahkan manual, di luar perhitungan BOM. */
    public function testOthersMaterialCanBeAddedManually(): void
    {
        $id = $this->requests->create($this->subconId, [[
            'material_id'        => $this->otherMaterialId,
            'requested_qty'      => '3',
            'is_others_material' => true,
        ]]);

        $item = $this->requests->detail($id)['items'][0];

        $this->assertTrue(db_bool($item['is_others_material']));
    }

    // ---------------------------------------------------- §70: daur hidup

    public function testStatusFollowsTheDefinedLifecycle(): void
    {
        $id = $this->createRequest('2');

        $this->requests->submit($id);
        $this->assertSame(MaterialRequestStatus::SUBMITTED->value, $this->requests->detail($id)['status']);

        $this->requests->approve($id);
        $this->assertSame(MaterialRequestStatus::APPROVED->value, $this->requests->detail($id)['status']);
    }

    /** Menyetujui yang belum diserahkan adalah lompatan yang tidak sah (§70). */
    public function testApprovingADraftIsRejected(): void
    {
        $id = $this->createRequest('2');

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak dapat dipindahkan/');

        $this->requests->approve($id);
    }

    public function testClosedRequestCannotMoveAnyFurther(): void
    {
        $id = $this->createRequest('2');
        $this->requests->close($id);

        $this->expectException(BusinessRuleException::class);

        $this->requests->submit($id);
    }

    // ---------------------------------------------------- §63: rantai MRQ→MPO

    /**
     * §34: rantainya adalah MRQ -> MPO, dan §64 meminta hubungan itu tercatat
     * sebagai relasi, bukan tersirat di satu kolom.
     */
    public function testConvertingToPoRecordsTheDocumentChain(): void
    {
        $id = $this->createRequest('2');
        $this->requests->submit($id);
        $this->requests->approve($id);

        $materialOrderId = $this->createMaterialOrder();
        $this->requests->markConvertedToPo($id, $materialOrderId);

        $this->assertSame(MaterialRequestStatus::CONVERTED_TO_PO->value, $this->requests->detail($id)['status']);

        $sources = ServiceFactory::documentReferenceService()
            ->sourcesOf(DocumentType::MATERIAL_ORDER, $materialOrderId);

        $this->assertCount(1, $sources);
        $this->assertSame(DocumentType::MATERIAL_REQUEST, $sources[0]['type']);
    }

    // ------------------------------------------------------------- bantuan

    private function createRequest(string $qty): int
    {
        return $this->requests->create($this->subconId, [[
            'material_id'   => $this->materialId,
            'requested_qty' => $qty,
            'unit_id'       => $this->unitId,
        ]]);
    }

    private function createMaterialOrder(): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('material_orders')->insert([
            'order_number' => 'MRQTEST-MO', 'purchase_order_id' => $this->txIds[0],
            'order_date' => date('Y-m-d'), 'status' => 'pending', 'total_amount' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return (int) $db->insertID();
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'MRQTEST-KG', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'MRQTEST-SC', 'name' => 'MRQTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        foreach ([['MRQTEST-MAT', 'Material'], ['MRQTEST-OTH', 'Others Material']] as [$code, $category]) {
            $db->table('main_products')->insert([
                'code' => $code, 'name' => $code, 'category' => $category,
                'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $productId = (int) $db->insertID();

            $db->table('main_product_details')->insert([
                'main_product_id' => $productId, 'subcon_id' => $this->subconId, 'quantity' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $detailIds[] = (int) $db->insertID();
        }
        [$this->materialId, $this->otherMaterialId] = $detailIds;

        foreach ([1, 2, 3] as $n) {
            $db->table('transactions')->insert([
                'code' => "MRQTEST-TX-{$n}", 'name_sj' => 'MRQTEST', 'subcon_id' => $this->subconId,
                'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->txIds[] = (int) $db->insertID();
        }
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM document_references WHERE source_document_code LIKE 'MRQ%' OR target_document_code LIKE 'MRQTEST-%'");
        $db->query("DELETE FROM audit_logs WHERE entity_type = 'material_request'");
        $db->query("DELETE FROM material_request_item_allocations WHERE material_request_item_id IN (SELECT i.id FROM material_request_items i JOIN material_requests r ON r.id = i.material_request_id JOIN subcons s ON s.id = r.subcon_id WHERE s.code LIKE 'MRQTEST-%')");
        $db->query("DELETE FROM material_request_items WHERE material_request_id IN (SELECT r.id FROM material_requests r JOIN subcons s ON s.id = r.subcon_id WHERE s.code LIKE 'MRQTEST-%')");
        $db->query("DELETE FROM material_requests WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'MRQTEST-%')");
        $db->query("DELETE FROM material_orders WHERE order_number LIKE 'MRQTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'MRQTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'MRQTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'MRQTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'MRQTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'MRQTEST-%'");

        $this->txIds = [];
    }
}
