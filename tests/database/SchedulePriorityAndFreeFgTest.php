<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\InventoryMovementType;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §20, §22, §23, §52, §53, §56 — kasus §101 nomor 6, 7,
 * 22, dan 23.
 *
 * Dua lubang yang berbagi satu pertanyaan: **stok yang sama diperebutkan dua
 * pihak — siapa yang mendapatkannya?**
 *
 * **§20.** `reserved()` menjawab "berapa yang sudah dijanjikan ke pihak lain",
 * dan jawabannya sama bagi setiap penanya. Dua schedule yang berebut material
 * sama karena itu sama-sama melihat kekurangan, padahal stoknya cukup untuk
 * salah satunya secara utuh. Angkanya konservatif — tidak pernah menjanjikan
 * berlebih — tetapi IRC tidak dapat memutuskan mana yang dipenuhi lebih dulu.
 *
 * **§52/§53.** Produksi berlebih tidak dibuang: kelebihannya menjadi Free FG
 * dan boleh memenuhi schedule lain. Secara struktur itu sudah mungkin; yang
 * tidak pernah ada adalah angkanya — sehingga kelebihan produksi tampak sama
 * saja dengan barang yang sudah ada pemiliknya.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class SchedulePriorityAndFreeFgTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $materialStockId;
    private int $fgStockId;
    private int $unitId;

    /** Schedule paling awal — SCH-A bertanggal lebih dulu daripada SCH-B. */
    private int $earlyTransactionId;
    private int $lateTransactionId;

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

    // ------------------------------------------- §20 / Case 6, 7: prioritas

    /**
     * Case 6 + 7, dan inti §20.
     *
     * Stok 100; SCH-A (lebih awal) minta 80, SCH-B minta 60. Yang lebih awal
     * mendapat seluruh 80; yang belakangan mendapat 20 sisanya dan kurang 40.
     *
     * Sebelum ini KEDUANYA dilaporkan kurang 40 — jawaban yang tidak salah,
     * tetapi tidak berguna: tidak ada yang tahu siapa yang sebenarnya kebagian.
     */
    public function testTheEarlierScheduleIsServedFirst(): void
    {
        $this->stockMaterial('100');
        $this->reserve($this->earlyTransactionId, '80');
        $this->reserve($this->lateTransactionId, '60');

        $queue = ServiceFactory::inventoryAvailabilityService()->servedByPriority($this->materialStockId);

        $this->assertCount(2, $queue);

        $this->assertSame($this->earlyTransactionId, $queue[0]['transaction_id'], 'Yang lebih awal harus di depan.');
        $this->assertSame(0, bccomp('80', $queue[0]['covered'], 6));
        $this->assertTrue($queue[0]['fully_covered']);

        $this->assertSame($this->lateTransactionId, $queue[1]['transaction_id']);
        $this->assertSame(0, bccomp('20', $queue[1]['covered'], 6), 'Yang belakangan mendapat sisanya.');
        $this->assertSame(0, bccomp('40', $queue[1]['short'], 6));
        $this->assertFalse($queue[1]['fully_covered']);
    }

    /**
     * Yang dibagikan tidak boleh melebihi yang ada — jumlah seluruh bagian
     * persis sama dengan stok fisiknya.
     */
    public function testTheSharesNeverExceedWhatIsPhysicallyThere(): void
    {
        $this->stockMaterial('100');
        $this->reserve($this->earlyTransactionId, '80');
        $this->reserve($this->lateTransactionId, '60');

        $total = '0';

        foreach (ServiceFactory::inventoryAvailabilityService()->servedByPriority($this->materialStockId) as $row) {
            $total = bcadd($total, $row['covered'], 6);
        }

        $this->assertSame(0, bccomp('100', $total, 6), 'Pembagian menciptakan stok yang tidak ada.');
    }

    /** Stok yang mencukupi keduanya membuat keduanya tertutup penuh. */
    public function testBothAreCoveredWhenThereIsEnoughForEveryone(): void
    {
        $this->stockMaterial('200');
        $this->reserve($this->earlyTransactionId, '80');
        $this->reserve($this->lateTransactionId, '60');

        foreach (ServiceFactory::inventoryAvailabilityService()->servedByPriority($this->materialStockId) as $row) {
            $this->assertTrue($row['fully_covered'], 'Stok cukup, tetapi ada yang dilaporkan kurang.');
        }
    }

    /**
     * Satu schedule dapat menanyakan bagiannya sendiri, tanpa perlu membaca
     * seluruh antrean — termasuk berapa banyak yang mengantre di depannya.
     */
    public function testAScheduleCanAskForItsOwnShare(): void
    {
        $this->stockMaterial('100');
        $this->reserve($this->earlyTransactionId, '80');
        $this->reserve($this->lateTransactionId, '60');

        $availability = ServiceFactory::inventoryAvailabilityService();

        $early = $availability->priorityShareOf($this->materialStockId, $this->earlyTransactionId);
        $late  = $availability->priorityShareOf($this->materialStockId, $this->lateTransactionId);

        $this->assertSame(0, $early['ahead_in_queue']);
        $this->assertTrue($early['fully_covered']);

        $this->assertSame(1, $late['ahead_in_queue']);
        $this->assertSame(0, bccomp('40', $late['short'], 6));
    }

    /** Transaksi tanpa reservasi atas material ini tidak mengantre sama sekali. */
    public function testATransactionWithoutAReservationHasNoShare(): void
    {
        $this->stockMaterial('100');
        $this->reserve($this->earlyTransactionId, '80');

        $this->assertNull(
            ServiceFactory::inventoryAvailabilityService()
                ->priorityShareOf($this->materialStockId, $this->lateTransactionId),
        );
    }

    // ------------------------------------- §52 / Case 22: overproduksi bebas

    /**
     * Case 22, dan inti §52: target 100, diproduksi 105 — lima unit di atas
     * target TIDAK dibuang, ia menjadi Free FG.
     */
    public function testOverproductionBecomesFreeStock(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->produceFg('105');

        $snapshot = ServiceFactory::fgAvailabilityService()->snapshot($this->fgStockId);

        $this->assertSame(0, bccomp('105', $snapshot['on_hand'], 6));
        $this->assertSame(0, bccomp('100', $snapshot['committed'], 6));
        $this->assertSame(0, bccomp('5', $snapshot['free'], 6), '§52: kelebihan produksi tidak dibuang.');
    }

    /** Tanpa kelebihan, tidak ada yang bebas — dan itu bukan kekurangan. */
    public function testNothingIsFreeWhenProductionExactlyMeetsTheTarget(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->produceFg('100');

        $this->assertSame(0, bccomp('0', ServiceFactory::fgAvailabilityService()->free($this->fgStockId), 6));
    }

    /**
     * §23: kelebihan bukan kekurangan. Bila yang terikat melebihi yang ada,
     * yang bebas adalah nol — bukan angka negatif yang terbaca sebagai utang.
     */
    public function testAShortfallIsNotReportedAsNegativeFreeStock(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->produceFg('60');

        $this->assertSame(0, bccomp('0', ServiceFactory::fgAvailabilityService()->free($this->fgStockId), 6));
    }

    // ------------------------------- §53 / Case 23: FG bebas dipakai schedule lain

    /**
     * Case 23. Dua schedule membutuhkan FG yang sama; produksi 120 menutup
     * keduanya (100 + 30 = 130 diminta, jadi 120 masih kurang 10).
     *
     * Yang dijaga di sini: FG **tidak terkunci** ke schedule yang
     * memproduksinya. Keduanya muncul sebagai pengikat, dan urutannya mengikuti
     * §20 — yang lebih awal di depan.
     */
    public function testFreeFgIsAvailableToAnotherSchedule(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->scheduleFg($this->lateTransactionId, '30');
        $this->produceFg('120');

        $commitments = ServiceFactory::fgAvailabilityService()->openCommitments($this->fgStockId);

        $this->assertCount(2, $commitments, 'FG terkunci ke schedule yang memproduksinya.');
        $this->assertSame($this->earlyTransactionId, $commitments[0]['transaction_id']);
        $this->assertSame($this->lateTransactionId, $commitments[1]['transaction_id']);

        $this->assertSame(0, bccomp('0', ServiceFactory::fgAvailabilityService()->free($this->fgStockId), 6));
    }

    /**
     * §56: yang mengurangi ikatan adalah FG yang sudah DITERIMA BAIK IRC —
     * bukan yang dikirim, bukan pula yang diterima fisik lalu ditolak.
     *
     * Schedule yang sudah terpenuhi berhenti mengikat, dan stok yang tersisa
     * menjadi bebas.
     */
    public function testAcceptedReceiptsReleaseTheCommitment(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->produceFg('105');

        $this->assertSame(0, bccomp('5', ServiceFactory::fgAvailabilityService()->free($this->fgStockId), 6));

        // 100 dikirim dan seluruhnya diterima baik → ikatannya lepas.
        $this->acceptFg($this->earlyTransactionId, delivered: '100', accepted: '100');

        $this->assertSame(
            [],
            ServiceFactory::fgAvailabilityService()->openCommitments($this->fgStockId),
            'Schedule yang sudah terpenuhi tidak lagi mengikat FG.',
        );
    }

    /**
     * Barang yang ditolak QC TIDAK melepaskan ikatannya — schedule-nya masih
     * kurang, dan FG yang tersisa masih dijanjikan kepadanya (§57).
     */
    public function testRejectedReceiptsDoNotReleaseTheCommitment(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->produceFg('105');

        $this->acceptFg($this->earlyTransactionId, delivered: '100', accepted: '90');

        $commitments = ServiceFactory::fgAvailabilityService()->openCommitments($this->fgStockId);

        $this->assertCount(1, $commitments);
        $this->assertSame(0, bccomp('10', $commitments[0]['outstanding'], 6), '§57: yang ditolak tidak memenuhi.');
    }

    /** Daftar FG bebas hanya memuat yang benar-benar punya kelebihan. */
    public function testTheFreeStockListOnlyShowsWhatIsActuallyFree(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->produceFg('105');

        $free = ServiceFactory::fgAvailabilityService()->freeStockForSubcon($this->subconId);
        $mine = array_values(array_filter($free, static fn (array $r): bool => $r['code'] === 'PFTEST-FG'));

        $this->assertCount(1, $mine);
        $this->assertSame(0, bccomp('5', $mine[0]['free'], 6));
    }

    // ---------------------------------------------------------------- layar

    /**
     * Angka prioritas tidak berguna kalau tidak ada yang membacanya. Layar
     * perencanaan harus menyatakan siapa yang kebagian — bukan hanya bahwa ada
     * kekurangan, yang sudah dikatakan kolom sebelahnya.
     */
    public function testThePlanningScreenSaysWhoIsServedFirst(): void
    {
        $this->stockMaterial('100');
        $this->reserve($this->earlyTransactionId, '80');
        $this->reserve($this->lateTransactionId, '60');

        $availability = ServiceFactory::inventoryAvailabilityService();

        $early = $this->renderPlanning([
            $this->planningRow($availability->priorityShareOf($this->materialStockId, $this->earlyTransactionId)),
        ]);
        $late = $this->renderPlanning([
            $this->planningRow($availability->priorityShareOf($this->materialStockId, $this->lateTransactionId)),
        ]);

        $this->assertStringContainsString('Giliran pertama', $early);
        $this->assertStringContainsString('Kebagian 20 dari 60', $late);
    }

    /** Belum punya reservasi berbeda dari giliran terakhir, dan dikatakan begitu. */
    public function testTheScreenDistinguishesNoQueueFromLastInQueue(): void
    {
        $html = $this->renderPlanning([$this->planningRow(null)]);

        $this->assertStringContainsString('Belum ada reservasi', $html);
    }

    /** §52: panel FG bebas menyatakan ketiga angkanya terpisah. */
    public function testTheFreeFgPanelSeparatesOnHandFromCommittedAndFree(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->produceFg('105');

        $html = view('transactions/_free_fg', [
            'freeFg' => ServiceFactory::fgAvailabilityService()->freeStockForSubcon($this->subconId),
        ]);

        $this->assertStringContainsString('PFTEST-FG', $html);
        $this->assertStringContainsString('Ada di gudang', $html);
        $this->assertStringContainsString('Terikat schedule', $html);
        $this->assertStringContainsString('PFTEST-TX-A', $html, 'Schedule yang masih mengikat harus disebut.');
    }

    /** Tidak ada kelebihan berarti panelnya tidak muncul sama sekali. */
    public function testTheFreeFgPanelStaysAwayWhenNothingIsFree(): void
    {
        $this->scheduleFg($this->earlyTransactionId, '100');
        $this->produceFg('100');

        $html = view('transactions/_free_fg', [
            'freeFg' => ServiceFactory::fgAvailabilityService()->freeStockForSubcon($this->subconId),
        ]);

        $this->assertStringNotContainsString('Barang Jadi Bebas', $html);
    }

    // ------------------------------------------------------------- bantuan

    /**
     * Satu baris perencanaan dengan angka secukupnya — yang diuji hanyalah
     * kolom giliran, jadi sisanya diisi apa adanya.
     *
     * @param array<string, mixed>|null $priority
     *
     * @return array<string, mixed>
     */
    private function planningRow(?array $priority): array
    {
        return [
            'material_code'       => 'PFTEST-MAT',
            'material_name'       => 'PFTEST Material',
            'unit_name'           => 'PFTEST-PCS',
            'requirement'         => '80',
            'on_hand'             => '100',
            'reserved'            => '60',
            'available'           => '40',
            'incoming'            => '0',
            'projected_available' => '40',
            'physical_shortage'   => '40',
            'projected_shortage'  => '40',
            'status'              => 'KURANG',
            'priority'            => $priority,
        ];
    }

    /** @param list<array<string, mixed>> $planning */
    private function renderPlanning(array $planning): string
    {
        return view('transactions/_material_planning', [
            'planning'    => $planning,
            'variances'   => [],
            'outstanding' => [],
        ]);
    }

    private function stockMaterial(string $qty): void
    {
        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $this->materialStockId,
            type: InventoryMovementType::OPENING_BALANCE,
            baseQty: $qty,
        );
    }

    private function produceFg(string $qty): void
    {
        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $this->fgStockId,
            type: InventoryMovementType::FG_PRODUCTION,
            baseQty: $qty,
        );
    }

    private function reserve(int $transactionId, string $qty): void
    {
        db_connect()->table('stock_reservations')->insert([
            'material_id'    => $this->materialStockId,
            'transaction_id' => $transactionId,
            'qty_reserved'   => $qty,
            'status'         => 'active',
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    private function scheduleFg(int $transactionId, string $qty): void
    {
        db_connect()->table('transaction_details')->insert([
            'transaction_id' => $transactionId,
            'product_id'     => $this->fgStockId,
            'code'           => 'PFTEST-DET',
            'qty'            => $qty,
            'description'    => 'PFTEST',
            'total'          => 0,
            'balance'        => 0,
            'created_by'     => 1,
            'updated_by'     => 1,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    private function acceptFg(int $transactionId, string $delivered, string $accepted): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('delivery_products')->insert([
            'date' => date('Y-m-d'), 'code' => 'PFTEST-DLV-' . $transactionId, 'status' => 'confirm',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $deliveryId = (int) $db->insertID();

        $db->table('delivery_product_details')->insert([
            'delivery_product_id' => $deliveryId,
            'product_id'          => $this->fgStockId,
            'transaction_id'      => $transactionId,
            'qty'                 => $delivered,
            'qty_received'        => $delivered,
            'qty_accepted'        => $accepted,
            'qty_rejected'        => bcsub($delivered, $accepted, 6),
            'price'               => 0,
            'price_service'       => 0,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'PFTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'PFTEST-SC', 'name' => 'PFTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        foreach ([['PFTEST-MAT', 'Material'], ['PFTEST-FG', 'FG']] as [$code, $category]) {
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
            $stockIds[] = (int) $db->insertID();
        }
        [$this->materialStockId, $this->fgStockId] = $stockIds;

        // §20: SCH-A bertanggal lebih awal, jadi ia yang di depan antrean.
        // `status_sj` sengaja bukan DRAFT supaya schedule-nya terhitung sudah
        // dilepas — schedule DRAFT tidak mengikat apa pun (§19).
        foreach ([['PFTEST-TX-A', '-10 days'], ['PFTEST-TX-B', '-2 days']] as [$code, $offset]) {
            $db->table('transactions')->insert([
                'code' => $code, 'name_sj' => $code, 'subcon_id' => $this->subconId,
                'date' => date('Y-m-d', strtotime($offset)),
                'status_sj' => 3,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $txIds[] = (int) $db->insertID();
        }
        [$this->earlyTransactionId, $this->lateTransactionId] = $txIds;
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM delivery_product_details WHERE delivery_product_id IN
                        (SELECT id FROM delivery_products WHERE code LIKE 'PFTEST-%')");
        $db->query("DELETE FROM delivery_products WHERE code LIKE 'PFTEST-%'");
        $db->query("DELETE FROM stock_reservations WHERE transaction_id IN
                        (SELECT id FROM transactions WHERE code LIKE 'PFTEST-%')");
        $db->query("DELETE FROM transaction_details WHERE transaction_id IN
                        (SELECT id FROM transactions WHERE code LIKE 'PFTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'PFTEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'PFTEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'PFTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'PFTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'PFTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'PFTEST-%'");
    }
}
