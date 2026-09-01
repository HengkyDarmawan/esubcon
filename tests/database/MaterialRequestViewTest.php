<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\MaterialRequestStatus;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §33, §113, §114, §141.
 *
 * §114 meminta satu hal terlihat jelas di layar persetujuan:
 *
 *     Diminta vs Disetujui
 *
 * dan §33 melarang yang diminta ditimpa. Aturan itu tidak dapat dijaga oleh
 * test service saja, karena yang dilanggar adalah **apa yang dapat disunting di
 * layar**: begitu kolom "Diminta" menjadi isian, MOQ dapat menghapus jejak
 * permintaan aslinya lewat form — tanpa service tahu apa-apa.
 *
 * Karena itu test di berkas ini merender partial-nya sungguhan.
 *
 * Batasnya dinyatakan apa adanya: halaman penuh (`view.php`, `create.php`)
 * meng-`extend` layout dashboard dan tidak dapat dirender di luar konteks
 * request, sehingga penjagaan tombol "Serahkan" dan catatan persetujuan di
 * halaman itu belum tercakup test.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class MaterialRequestViewTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $unitId;
    private int $materialId;
    private int $transactionId;
    private int $requestId;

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

    // -------------------------------------------------- §33/§114: yang diminta

    /**
     * Inti §33 di lapisan layar: kolom "Diminta" tidak boleh menjadi isian.
     */
    public function testRequestedQuantityIsNeverAnEditableField(): void
    {
        $html = $this->renderView(canApprove: true);

        $this->assertStringNotContainsString(
            'name="requested_qty[',
            $html,
            '§33: kuantitas yang diminta tidak boleh dapat disunting di layar persetujuan.',
        );
        $this->assertStringContainsString('name="approved_qty[', $html, 'Yang disetujui justru harus dapat diisi.');
    }

    /** §114: keduanya terlihat berdampingan. */
    public function testBothRequestedAndApprovedAreShown(): void
    {
        $html = $this->renderView(canApprove: true);

        $this->assertStringContainsString('Diminta', $html);
        $this->assertStringContainsString('Disetujui', $html);
        $this->assertStringContainsString('Selisih', $html);
    }

    /** MOQ terlihat sebagai selisih, bukan hanya sebagai dua angka. */
    public function testMoqDifferenceIsVisible(): void
    {
        $this->approveWithMoq();

        $html = $this->renderView(canApprove: false);

        $this->assertStringContainsString('MOQ', $html, 'Alasan penyesuaian harus terbaca.');
        $this->assertStringContainsString('table-warning', $html, 'Baris yang berbeda harus tersorot.');
    }

    // ------------------------------------------------------ §141: pemisahan

    /**
     * §114 milik IRC. Pengguna tanpa hak menyetujui tidak boleh melihat
     * isian persetujuan sama sekali — bukan sekadar tombolnya disembunyikan.
     */
    public function testApprovalFieldsAreHiddenWithoutPermission(): void
    {
        $html = $this->renderView(canApprove: false);

        $this->assertStringNotContainsString('name="approved_qty[', $html);
        $this->assertStringNotContainsString('name="adjustment_reason[', $html);
    }

    // ------------------------------------------------- §29/§30: asal schedule

    /**
     * §29: asal-usulnya terbaca. §30: itu mencatat sebab, bukan mengunci stok —
     * karena itu labelnya "Asal Schedule", bukan "Dialokasikan".
     */
    public function testScheduleOriginIsShown(): void
    {
        $html = $this->renderView(canApprove: true);

        $this->assertStringContainsString('Asal Schedule', $html);
        $this->assertStringContainsString('MRVTEST-TX', $html, '§110: nomor schedule-nya, bukan id.');
        $this->assertStringContainsString('tidak mengunci stok', $html);
    }

    // ------------------------------------------------------------- §113

    /** Layar permintaan menampilkan kelima angka §22 sebagai dasar keputusan. */
    public function testCreateScreenShowsTheFiveInventoryNumbers(): void
    {
        $html = view('material_requests/_material_picker', [
            'materials' => ServiceFactory::inventoryAvailabilityService()->overviewForSubcon($this->subconId),
        ]);

        foreach (['On Hand', 'Reserved', 'Available', 'Incoming', 'Projected'] as $label) {
            $this->assertStringContainsString($label, $html, "§22: kolom `{$label}` harus terlihat.");
        }

        $this->assertStringContainsString('name="requested_qty[', $html, '§28: subcon yang mengisi jumlahnya.');
    }

    public function testCreateScreenWarnsThatReservedIsNotALock(): void
    {
        $html = view('material_requests/_material_picker', [
            'materials' => ServiceFactory::inventoryAvailabilityService()->overviewForSubcon($this->subconId),
        ]);

        $this->assertStringContainsString('bukan penguncian fisik', $html, '§30 harus dinyatakan, bukan diasumsikan.');
    }

    // ------------------------------------------------------------- bantuan

    private function renderView(bool $canApprove): string
    {
        $request = ServiceFactory::materialRequestService()->detail($this->requestId);

        // Partial, bukan halaman penuh: halaman penuhnya meng-`extend` layout
        // dashboard, yang tidak dapat dirender di luar konteks request.
        return view('material_requests/_approval_table', [
            'request'    => $request,
            'canApprove' => $canApprove,
        ]);
    }

    private function approveWithMoq(): void
    {
        $service = ServiceFactory::materialRequestService();
        $itemId  = (int) $service->detail($this->requestId)['items'][0]['id'];

        $service->submit($this->requestId);
        $service->approve($this->requestId, [$itemId => ['qty' => '10', 'reason' => 'MOQ']]);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'MRVTEST-KG', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'MRVTEST-SC', 'name' => 'MRVTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'MRVTEST-MAT', 'name' => 'MRVTEST Material', 'category' => 'Material',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $productId, 'subcon_id' => $this->subconId, 'quantity' => 250,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->materialId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'MRVTEST-TX', 'name_sj' => 'MRVTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        $this->requestId = ServiceFactory::materialRequestService()->create($this->subconId, [[
            'material_id'   => $this->materialId,
            'requested_qty' => '2',
            'unit_id'       => $this->unitId,
            'allocations'   => [$this->transactionId => '2'],
        ]]);
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type = 'material_request'");
        $db->query("DELETE FROM material_request_item_allocations WHERE material_request_item_id IN (SELECT i.id FROM material_request_items i JOIN material_requests r ON r.id = i.material_request_id JOIN subcons s ON s.id = r.subcon_id WHERE s.code LIKE 'MRVTEST-%')");
        $db->query("DELETE FROM material_request_items WHERE material_request_id IN (SELECT r.id FROM material_requests r JOIN subcons s ON s.id = r.subcon_id WHERE s.code LIKE 'MRVTEST-%')");
        $db->query("DELETE FROM material_requests WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE 'MRVTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'MRVTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'MRVTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'MRVTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'MRVTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'MRVTEST-%'");
    }
}
