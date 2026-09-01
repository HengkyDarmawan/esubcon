<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\InventoryMovementType;
use App\Enums\ScheduleLifecycle;
use App\Exceptions\BusinessRuleException;
use App\Services\ScheduleRevisionService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §19, §66, §68, §70, §90.
 *
 * §19 menyebut REVISED dalam dua kalimat, dan kalimat keduanya yang menentukan:
 *
 *   > Used when a released schedule needs correction.
 *   > **Preserve prior version/history.**
 *
 * `ScheduleLifecycle` punya lima keadaan tetapi tidak REVISED, karena tidak ada
 * satu pun tempat menyimpan versi sebelumnya. Menambahkan keadaannya tanpa
 * riwayatnya hanya akan menjadi label yang tidak dapat dipertanggungjawabkan:
 * "pernah diubah" tanpa "diubah dari apa".
 *
 * Yang dikunci di berkas ini:
 *
 *   - versi lama benar-benar dibekukan, dan tidak ikut berubah;
 *   - nomor revisi DIHITUNG, bukan disimpan (§70);
 *   - yang sudah selesai atau dibatalkan tidak dapat direvisi (§66);
 *   - koreksi wajib beralasan.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class ScheduleRevisionServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private ScheduleRevisionService $revisions;

    private int $subconId;
    private int $transactionId;
    private int $draftTransactionId;
    private int $fgStockId;
    private int $detailAId;
    private int $detailBId;
    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->revisions = ServiceFactory::scheduleRevisionService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------ §90: versi lama dibekukan

    /**
     * Test terpenting di berkas ini: versi lamanya benar-benar tersimpan, dan
     * TIDAK ikut berubah ketika yang berlaku berubah.
     */
    public function testThePriorVersionIsFrozenAndDoesNotFollowTheNewOne(): void
    {
        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Order dikurangi pembeli');

        $history = $this->revisions->revisions($this->transactionId);

        $this->assertCount(1, $history);
        $this->assertSame(1, (int) $history[0]['revision'], 'Revisi 1 adalah bentuk aslinya.');

        $frozen = $this->lineOf($history[0], $this->detailAId);
        $this->assertSame(0, bccomp('100', $frozen['qty'], 6), 'Potretnya ikut berubah — itu bukan potret.');

        // Yang berlaku sekarang memang sudah berubah.
        $this->assertSame(0, bccomp('80', $this->currentQty($this->detailAId), 6));
    }

    /** Baris yang tidak dikoreksi ikut dibekukan — potretnya utuh, bukan sebagian. */
    public function testEveryLineIsFrozenNotOnlyTheCorrectedOne(): void
    {
        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Order dikurangi');

        $history = $this->revisions->revisions($this->transactionId);

        $this->assertCount(2, $history[0]['details'], 'Potret harus memuat seluruh baris schedule.');
        $this->assertSame(0, bccomp('40', $this->lineOf($history[0], $this->detailBId)['qty'], 6));
    }

    /** §16: BOM yang dipakai ikut dibekukan — ia yang menentukan kebutuhan material. */
    public function testTheBomInEffectIsFrozenTogetherWithTheQuantity(): void
    {
        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Order dikurangi');

        $frozen = $this->lineOf($this->revisions->revisions($this->transactionId)[0], $this->detailAId);

        $this->assertSame(4321, (int) $frozen['fix_main_bom_id']);
    }

    public function testASecondRevisionFreezesTheStateAfterTheFirst(): void
    {
        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Koreksi pertama');
        $this->revisions->revise($this->transactionId, [$this->detailAId => '60'], 'Koreksi kedua');

        $history = $this->revisions->revisions($this->transactionId);

        $this->assertCount(2, $history);
        $this->assertSame(2, (int) $history[0]['revision'], 'Terbaru lebih dulu.');

        // Rev 1 = bentuk asli (100); Rev 2 = keadaan setelah koreksi pertama (80).
        $this->assertSame(0, bccomp('80', $this->lineOf($history[0], $this->detailAId)['qty'], 6));
        $this->assertSame(0, bccomp('100', $this->lineOf($history[1], $this->detailAId)['qty'], 6));
        $this->assertSame(0, bccomp('60', $this->currentQty($this->detailAId), 6));
    }

    // ------------------------------------------------- §70: nomornya dihitung

    /**
     * §70: nomor revisi tidak disimpan sebagai kolom — ia dihitung dari
     * potretnya. Kolom yang menyimpan hal yang dapat dihitung adalah hal
     * berikutnya yang menyimpang.
     */
    public function testTheRevisionNumberIsDerivedFromTheStoredSnapshots(): void
    {
        $this->assertSame(0, $this->revisions->revisionCount($this->transactionId));

        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Koreksi');
        $this->assertSame(1, $this->revisions->revisionCount($this->transactionId));

        $this->revisions->revise($this->transactionId, [$this->detailAId => '60'], 'Koreksi lagi');
        $this->assertSame(2, $this->revisions->revisionCount($this->transactionId));
    }

    // --------------------------------------------------- §19: daur hidupnya

    public function testAReleasedScheduleBecomesRevisedOnceCorrected(): void
    {
        $lifecycle = ServiceFactory::scheduleLifecycleService();

        $this->assertSame(ScheduleLifecycle::RELEASED, $lifecycle->statusOf($this->transactionId));

        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Koreksi');

        $this->assertSame(ScheduleLifecycle::REVISED, $lifecycle->statusOf($this->transactionId));
    }

    /**
     * Begitu pekerjaannya bergerak, keadaan operasional yang lebih menentukan.
     * Riwayat revisinya tidak hilang — ia terbaca di panelnya sendiri.
     */
    public function testOnceWorkStartsTheOperationalStateWins(): void
    {
        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Koreksi');
        $this->startProduction();

        $this->assertSame(
            ScheduleLifecycle::IN_PROGRESS,
            ServiceFactory::scheduleLifecycleService()->statusOf($this->transactionId),
        );
        $this->assertSame(1, $this->revisions->revisionCount($this->transactionId), 'Riwayatnya tetap ada.');
    }

    // --------------------------------------------------------- §66: penjagaan

    /** Draft belum menggerakkan apa pun — ia disunting biasa, bukan direvisi. */
    public function testADraftScheduleIsNotRevised(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/masih draft/');

        $this->revisions->revise($this->draftTransactionId, [$this->detailAId => '80'], 'Koreksi');
    }

    /** §66: yang sudah dibatalkan tidak disunting; koreksinya schedule baru. */
    public function testACancelledScheduleCannotBeRevised(): void
    {
        db_connect()->table('transactions')
            ->where('id', $this->transactionId)
            ->update(['status_cancel' => 1]);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak dapat direvisi/');

        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Koreksi');
    }

    /** §49: koreksi tanpa alasan tidak dapat dibedakan dari salah ketik kedua. */
    public function testACorrectionWithoutAReasonIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/memerlukan alasan/');

        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], '   ');
    }

    /**
     * Menurunkan qty menjadi nol berarti membatalkan barisnya, dan pembatalan
     * punya jalurnya sendiri — menyamarkannya sebagai revisi membuat baris
     * hilang tanpa nama.
     */
    public function testDroppingALineToZeroIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/lebih besar dari nol/');

        $this->revisions->revise($this->transactionId, [$this->detailAId => '0'], 'Dibatalkan');
    }

    /** Koreksi yang tidak mengubah apa pun bukan revisi. */
    public function testACorrectionThatChangesNothingIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/tidak ada yang perlu direvisi/');

        $this->revisions->revise($this->transactionId, [$this->detailAId => '100'], 'Tidak ada yang berubah');
    }

    /** Baris milik schedule lain tidak dapat dititipkan lewat koreksi ini. */
    public function testALineFromAnotherScheduleIsRejected(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/bukan milik schedule ini/');

        $this->revisions->revise($this->transactionId, [999999 => '10'], 'Koreksi');
    }

    /**
     * Penolakan tidak boleh menyisakan separuh pekerjaan: tidak ada potret, dan
     * angkanya tetap seperti semula.
     */
    public function testARejectedCorrectionLeavesNothingBehind(): void
    {
        try {
            $this->revisions->revise($this->transactionId, [$this->detailAId => '0'], 'Dibatalkan');
            $this->fail('Koreksi ke nol seharusnya ditolak.');
        } catch (BusinessRuleException) {
            // diharapkan
        }

        $this->assertSame(0, $this->revisions->revisionCount($this->transactionId));
        $this->assertSame(0, bccomp('100', $this->currentQty($this->detailAId), 6));
    }

    // ---------------------------------------------------------------- layar

    /**
     * Riwayat yang tersimpan tetapi tidak dapat dibuka sama saja dengan tidak
     * ada — pertanyaan "kenapa angkanya berbeda dari yang saya ingat?" tetap
     * tanpa jawaban.
     */
    public function testTheHistoryPanelShowsTheFrozenNumbersAndTheReason(): void
    {
        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Order dikurangi pembeli');

        $html = $this->renderPanel();

        $this->assertStringContainsString('Rev 1', $html);
        $this->assertStringContainsString('Order dikurangi pembeli', $html, '§49: alasannya harus terbaca.');
        $this->assertStringContainsString('>100<', $html, 'Angka SEBELUM koreksi yang ditampilkan.');
    }

    /** Panel menyatakan bahwa yang ditampilkan adalah keadaan SEBELUM koreksi. */
    public function testThePanelSaysTheNumbersArePreCorrection(): void
    {
        $this->revisions->revise($this->transactionId, [$this->detailAId => '80'], 'Koreksi');

        $this->assertStringContainsString('keadaan sebelum', $this->renderPanel());
    }

    /**
     * Panel tetap muncul sebelum ada riwayatnya, selama schedule masih boleh
     * dikoreksi — menyembunyikannya membuat kemampuan itu tidak dapat ditemukan
     * siapa pun.
     */
    public function testThePanelIsReachableBeforeTheFirstRevision(): void
    {
        $html = $this->renderPanel();

        $this->assertStringContainsString('belum pernah dikoreksi', $html);
    }

    /** Schedule yang tidak boleh dikoreksi dan belum pernah direvisi tidak menampilkan apa pun. */
    public function testThePanelStaysAwayForADraftScheduleWithNoHistory(): void
    {
        $html = view('transactions/_revisions', [
            'revisions'   => $this->revisions->revisions($this->draftTransactionId),
            'transaction' => ['id' => $this->draftTransactionId, 'details' => []],
            'isRevisable' => $this->revisions->isRevisable($this->draftTransactionId),
        ]);

        $this->assertStringNotContainsString('Riwayat Revisi', $html);
    }

    /**
     * `isRevisable()` menjawab pertanyaan yang sama dengan `revise()`, sehingga
     * tombolnya tidak muncul untuk sesuatu yang pasti ditolak. Penjagaan yang
     * sebenarnya tetap di service — menyembunyikan tombol bukan penjagaan (§5).
     */
    public function testIsRevisableAgreesWithWhatReviseWouldDo(): void
    {
        $this->assertTrue($this->revisions->isRevisable($this->transactionId));
        $this->assertFalse($this->revisions->isRevisable($this->draftTransactionId));
    }

    // ------------------------------------------------------------- bantuan

    private function renderPanel(): string
    {
        return view('transactions/_revisions', [
            'revisions'   => $this->revisions->revisions($this->transactionId),
            'transaction' => [
                'id'      => $this->transactionId,
                'details' => db_connect()->table('transaction_details')
                    ->where('transaction_id', $this->transactionId)
                    ->orderBy('id', 'ASC')
                    ->get()->getResultArray(),
            ],
            'isRevisable' => $this->revisions->isRevisable($this->transactionId),
        ]);
    }

    /**
     * @param array<string, mixed> $revision
     *
     * @return array<string, mixed>
     */
    private function lineOf(array $revision, int $detailId): array
    {
        foreach ($revision['details'] as $line) {
            if ((int) $line['transaction_detail_id'] === $detailId) {
                return $line;
            }
        }

        $this->fail("Baris #{$detailId} tidak ada di potret revisi.");
    }

    private function currentQty(int $detailId): string
    {
        $row = db_connect()->table('transaction_details')
            ->select('qty')
            ->where('id', $detailId)
            ->get()->getFirstRow('array');

        return bcadd((string) $row['qty'], '0', 6);
    }

    /** Produksi dicatat — schedule mulai bergerak (§19). */
    private function startProduction(): void
    {
        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $this->fgStockId,
            type: InventoryMovementType::FG_PRODUCTION,
            baseQty: '10',
        );

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('employees')->insert([
            'code' => 'SRVTEST-EMP', 'name' => 'SRVTEST Emp', 'position' => 'Operator',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $employeeId = (int) $db->insertID();

        $db->table('machines')->insert([
            'code' => 'SRVTEST-MCH', 'name' => 'SRVTEST Machine',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $machineId = (int) $db->insertID();

        $db->table('checkups')->insert([
            'date_fix' => date('Y-m-d'), 'date_use' => date('Y-m-d'),
            'employee_id' => $employeeId, 'machine_id' => $machineId,
            'transaction_id' => $this->transactionId, 'product_id' => $this->fgStockId,
            'total_production' => 10, 'total_ok1' => 10, 'total_ng1' => 0,
            'status' => 1, 'lot_produksi' => 'SRVTEST-LOT',
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'SRVTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'SRVTEST-SC', 'name' => 'SRVTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'SRVTEST-FG', 'name' => 'SRVTEST FG', 'category' => 'FG',
            'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $productId, 'subcon_id' => $this->subconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->fgStockId = (int) $db->insertID();

        // `status_sj = 3` berarti sudah dilepas; DRAFT adalah 0.
        $db->table('transactions')->insert([
            'code' => 'SRVTEST-TX', 'name_sj' => 'SRVTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'status_sj' => 3,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'SRVTEST-DRAFT', 'name_sj' => 'SRVTEST Draft', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'status_sj' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->draftTransactionId = (int) $db->insertID();

        foreach ([['SRVTEST-A', '100'], ['SRVTEST-B', '40']] as [$code, $qty]) {
            $db->table('transaction_details')->insert([
                'transaction_id' => $this->transactionId,
                'product_id'     => $this->fgStockId,
                'code'           => $code,
                'qty'            => $qty,
                'description'    => 'SRVTEST',
                'total'          => 0,
                'balance'        => 0,
                // §16: BOM yang dipakai ikut dibekukan bersama qty-nya.
                'fix_main_bom_id' => 4321,
                'created_by'     => 1,
                'updated_by'     => 1,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $detailIds[] = (int) $db->insertID();
        }
        [$this->detailAId, $this->detailBId] = $detailIds;
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type = 'transaction'");
        $db->query("DELETE FROM transaction_revision_details WHERE transaction_revision_id IN
                        (SELECT id FROM transaction_revisions WHERE transaction_id IN
                            (SELECT id FROM transactions WHERE code LIKE 'SRVTEST-%'))");
        $db->query("DELETE FROM transaction_revisions WHERE transaction_id IN
                        (SELECT id FROM transactions WHERE code LIKE 'SRVTEST-%')");
        $db->query("DELETE FROM checkups WHERE lot_produksi LIKE 'SRVTEST-%'");
        $db->query("DELETE FROM machines WHERE code LIKE 'SRVTEST-%'");
        $db->query("DELETE FROM employees WHERE code LIKE 'SRVTEST-%'");
        $db->query("DELETE FROM transaction_details WHERE transaction_id IN
                        (SELECT id FROM transactions WHERE code LIKE 'SRVTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'SRVTEST-%'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'SRVTEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN
                        (SELECT id FROM main_products WHERE code LIKE 'SRVTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'SRVTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'SRVTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'SRVTEST-%'");
    }
}
