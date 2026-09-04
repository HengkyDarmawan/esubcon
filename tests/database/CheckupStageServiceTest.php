<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleException;
use App\Services\CheckupStageService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §45, §48, §49, §51, §96, §102, §142.
 *
 * Port 10 memindahkan bentuk alur QC ke data, port 23 memberi hasilnya tempat
 * menyimpan yang tidak terbatas tiga kolom. Yang belum: tidak ada satu pun yang
 * MEMBACANYA. Konfirmasi tahap masih ditulis di controller dan dua hal terkunci
 * pada angka mati.
 *
 * Berkas ini menguji keduanya pada alur EMPAT tahap, karena hanya di sanalah
 * perbedaannya terlihat:
 *
 *   - tahap akhir diturunkan dari alurnya, bukan dianggap selalu tahap 3.
 *     Kalau tidak, FG masuk persediaan sebelum pemeriksaan terakhir — barang
 *     yang belum lolos QC sudah terhitung siap kirim;
 *   - tahap keempat dapat dikonfirmasi sama sekali, meskipun kolom lama tidak
 *     punya tempat untuknya.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class CheckupStageServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private CheckupStageService $stages;

    private int $subconId;
    private int $fourStageSubconId;
    private int $checkupId;
    private int $fourStageCheckupId;
    private int $stockId;
    private int $fourStageStockId;

    /** Petugas QC fixture — ditugaskan pada setiap tahap kedua ke atas. */
    private int $qcUserId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->stages = ServiceFactory::checkupStageService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------ §51: tahap akhir diturunkan

    /**
     * Test terpenting di berkas ini.
     *
     * Pada alur empat tahap, tahap 3 BUKAN tahap akhir. Kode lama memposting FG
     * di sana tanpa memeriksa alurnya — barang yang belum lolos pemeriksaan
     * terakhir sudah terhitung siap kirim.
     */
    public function testFinishedGoodsAreNotPostedAtTheThirdStageOfAFourStageFlow(): void
    {
        $this->confirmFourStage(1, '98', '2');
        $this->confirmFourStage(2, '95', '3');
        $result = $this->confirmFourStage(3, '92', '3');

        $this->assertFalse($result['is_final'], 'Tahap 3 bukan tahap akhir pada alur empat tahap.');
        $this->assertNull($result['movement_id']);
        $this->assertSame(0, bccomp('0', $this->stock($this->fourStageStockId), 6));
    }

    public function testFinishedGoodsArePostedAtTheRealFinalStage(): void
    {
        $this->confirmFourStage(1, '98', '2');
        $this->confirmFourStage(2, '95', '3');
        $this->confirmFourStage(3, '92', '3');
        $result = $this->confirmFourStage(4, '90', '2');

        $this->assertTrue($result['is_final']);
        $this->assertNotNull($result['movement_id']);
        $this->assertSame(0, bccomp('90', $this->stock($this->fourStageStockId), 6));
    }

    /** Pada alur tiga tahap, tahap 3 memang tahap akhir — perilaku lama tetap. */
    public function testTheThreeStageFlowStillPostsAtStageThree(): void
    {
        $this->confirm(1, '98', '2');
        $this->confirm(2, '95', '3');
        $result = $this->confirm(3, '92', '3');

        $this->assertTrue($result['is_final']);
        $this->assertSame(0, bccomp('92', $this->stock($this->stockId), 6));
    }

    // ---------------------------------------------- §45: tahap tanpa kolom

    /**
     * Tahap keempat tidak punya `legacy_slot`, dan itu bukan kegagalan: kolom
     * lama memang hanya menampung tiga. Yang penting hasilnya tetap tersimpan.
     */
    public function testTheFourthStageIsRecordedEvenWithoutALegacyColumn(): void
    {
        $this->confirmFourStage(1, '98', '2');
        $this->confirmFourStage(2, '95', '3');
        $this->confirmFourStage(3, '92', '3');
        $this->confirmFourStage(4, '90', '2');

        $summary = $this->stages->summaryFor($this->fourStageCheckupId);

        $this->assertCount(4, $summary);
        $this->assertTrue($summary[3]['recorded'], '§45: tahap keempat harus tercatat.');
        $this->assertSame(0, bccomp('90', $summary[3]['good'], 6));
        $this->assertTrue($summary[3]['is_final']);
    }

    /** §96/§142: kolom lama tetap ditulis untuk tahap yang punya tempatnya. */
    public function testLegacyColumnsAreStillWrittenForTheFirstThreeStages(): void
    {
        $this->confirm(1, '98', '2');
        $this->confirm(2, '95', '3');

        $row = db_connect()->table('checkups')->where('id', $this->checkupId)->get()->getFirstRow('array');

        $this->assertSame(0, bccomp('98', (string) $row['total_ok1'], 0));
        $this->assertSame(0, bccomp('95', (string) $row['total_ok2'], 0));
        $this->assertSame(2, (int) $row['status']);
    }

    // -------------------------------------------------- §48: urutan tahap

    /**
     * Melompati tahap membuat input tahap berikutnya diambil dari tahap yang
     * lebih jauh — angkanya terlihat wajar, padahal satu pemeriksaan tidak
     * pernah terjadi.
     */
    public function testAStageCannotBeSkipped(): void
    {
        $this->confirm(1, '98', '2');

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/belum dicatat/');

        $this->confirm(3, '90', '2');
    }

    /** §102: barang tidak dapat bertambah di dalam pemeriksaan. */
    public function testAStageCannotProduceMoreThanItReceived(): void
    {
        $this->confirm(1, '98', '2');

        $this->expectException(BusinessRuleException::class);

        $this->confirm(2, '99', '0');
    }

    // ------------------------------------------------- §49: koreksi & stok

    /**
     * Koreksi tahap akhir memposting SELISIHNYA.
     *
     * Memposting ulang angka penuh akan menggandakan persediaan atas barang yang
     * sama — 92 menjadi 182 hanya karena satu angka diperbaiki.
     */
    public function testCorrectingTheFinalStagePostsOnlyTheDifference(): void
    {
        $this->confirm(1, '98', '2');
        $this->confirm(2, '95', '3');
        $this->confirm(3, '92', '3');

        $this->assertSame(0, bccomp('92', $this->stock($this->stockId), 6));

        $this->stages->confirm(
            checkupId: $this->checkupId,
            sequence: 3,
            good: '90',
            ng: '5',
            revisionReason: 'Salah hitung saat pencatatan pertama',
            actorId: $this->qcUserId,
        );

        $this->assertSame(
            0,
            bccomp('90', $this->stock($this->stockId), 6),
            'Koreksi menggandakan persediaan, bukan memperbaikinya.',
        );
    }

    /** Koreksi yang menaikkan angka menambah selisihnya, bukan seluruhnya. */
    public function testAnUpwardCorrectionAddsOnlyTheDifference(): void
    {
        $this->confirm(1, '98', '2');
        $this->confirm(2, '95', '3');
        $this->confirm(3, '90', '5');

        $this->stages->confirm(
            checkupId: $this->checkupId,
            sequence: 3,
            good: '93',
            ng: '2',
            revisionReason: 'Tiga unit terlewat dihitung',
            actorId: $this->qcUserId,
        );

        $this->assertSame(0, bccomp('93', $this->stock($this->stockId), 6));
    }

    /** §49: koreksi tanpa alasan tidak dapat dibedakan dari salah ketik kedua. */
    public function testACorrectionWithoutAReasonIsRejected(): void
    {
        $this->confirm(1, '98', '2');

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/memerlukan alasan/');

        $this->confirm(1, '96', '4');
    }

    /**
     * Koreksi tahap awal tidak boleh memundurkan checkup yang sudah selesai —
     * status hanya maju.
     */
    public function testCorrectingAnEarlyStageDoesNotRewindTheCheckupStatus(): void
    {
        $this->confirm(1, '98', '2');
        $this->confirm(2, '95', '3');
        $this->confirm(3, '92', '3');

        $this->stages->confirm(
            checkupId: $this->checkupId,
            sequence: 1,
            good: '97',
            ng: '3',
            revisionReason: 'Koreksi tahap pertama',
        );

        $row = db_connect()->table('checkups')->where('id', $this->checkupId)->get()->getFirstRow('array');
        $this->assertSame(3, (int) $row['status'], 'Checkup yang sudah selesai mundur ke tahap awal.');
    }

    // ------------------------------------------------ §70: tahap berikutnya

    /**
     * Tahap berikutnya diturunkan dari apa yang sudah tercatat, bukan dari
     * `checkups.status` — status adalah angka yang dapat tertinggal.
     */
    public function testNextStageIsDerivedFromWhatHasBeenRecorded(): void
    {
        $this->assertSame(1, $this->stages->nextStageFor($this->fourStageCheckupId)['sequence']);

        $this->confirmFourStage(1, '98', '2');
        $this->assertSame(2, $this->stages->nextStageFor($this->fourStageCheckupId)['sequence']);

        $this->confirmFourStage(2, '95', '3');
        $this->confirmFourStage(3, '92', '3');
        $this->assertSame(4, $this->stages->nextStageFor($this->fourStageCheckupId)['sequence']);

        $this->confirmFourStage(4, '90', '2');
        $this->assertNull($this->stages->nextStageFor($this->fourStageCheckupId), 'Alurnya sudah selesai.');
    }

    // ------------------------------------------------------------- bantuan

    /**
     * @return array{stage_id:int, is_final:bool, movement_id:int|null}
     *
     * Aktornya petugas QC fixture. Sejak tahap tanpa petugas berhenti terbuka
     * (§4), sebuah alur baru sah bila petugas tiap tahapnya sudah ditetapkan —
     * jadi menyertakan aktor di sini bukan melunakkan pengujian, melainkan
     * membuat fixture-nya menggambarkan konfigurasi yang benar-benar mungkin.
     */
    private function confirm(int $sequence, string $good, string $ng): array
    {
        return $this->stages->confirm(
            checkupId: $this->checkupId,
            sequence: $sequence,
            good: $good,
            ng: $ng,
            actorId: $this->qcUserId,
        );
    }

    /** @return array{stage_id:int, is_final:bool, movement_id:int|null} */
    private function confirmFourStage(int $sequence, string $good, string $ng): array
    {
        return $this->stages->confirm(
            checkupId: $this->fourStageCheckupId,
            sequence: $sequence,
            good: $good,
            ng: $ng,
            actorId: $this->qcUserId,
        );
    }

    private function stock(int $stockId): string
    {
        $row = db_connect()->table('main_product_details')
            ->select('quantity')
            ->where('id', $stockId)
            ->get()->getFirstRow('array');

        return bcadd((string) $row['quantity'], '0', 6);
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach (['CSSTEST-SC3', 'CSSTEST-SC4'] as $code) {
            $db->table('subcons')->insert([
                'code' => $code, 'name' => $code, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $subconIds[] = (int) $db->insertID();
        }
        [$this->subconId, $this->fourStageSubconId] = $subconIds;

        // Petugas QC dibuat lebih dulu; `addWorkflow()` menugaskannya pada tiap
        // tahap kedua ke atas. Tanpa itu alurnya tidak sah menurut §4 — tahap
        // tanpa petugas tidak dapat dijalankan siapa pun, dan lot berhenti di
        // sana.
        $this->qcUserId = $this->addQcUser();

        $this->addWorkflow($this->subconId, [
            [1, 'Initial Checkup', false, 1],
            [2, 'QC Stage 2', false, 2],
            [3, 'Final QC', true, 3],
        ]);

        // §45: alur berempat tahap — yang keempat sengaja tanpa legacy_slot,
        // karena kolom lama memang hanya menyediakan tiga.
        $this->addWorkflow($this->fourStageSubconId, [
            [1, 'Initial Checkup', false, 1],
            [2, 'QC Stage 2', false, 2],
            [3, 'QC Stage 3', false, 3],
            [4, 'Final QC', true, null],
        ]);

        [$this->checkupId, $this->stockId]                   = $this->addCheckup($this->subconId, 'CSSTEST-LOT-3');
        [$this->fourStageCheckupId, $this->fourStageStockId] = $this->addCheckup($this->fourStageSubconId, 'CSSTEST-LOT-4');
    }

    /** @param list<array{0:int,1:string,2:bool,3:int|null}> $steps */
    private function addWorkflow(int $subconId, array $steps): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('quality_workflows')->insert([
            'subcon_id' => $subconId, 'name' => 'CSSTEST Workflow', 'revision' => 1,
            'effective_from' => date('Y-m-d'), 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $workflowId = (int) $db->insertID();

        foreach ($steps as [$sequence, $name, $isFinal, $slot]) {
            $db->query(
                'INSERT INTO quality_workflow_steps
                     (quality_workflow_id, sequence, stage_name, is_final, legacy_slot, created_at, updated_at)
                 VALUES (?, ?, ?, ' . ($isFinal ? 'true' : 'false') . ', ?, NOW(), NOW())',
                [$workflowId, $sequence, $name, $slot],
            );

            // Tahap pertama sengaja dibiarkan tanpa petugas: ia dicatat
            // pelaksana produksi saat membuat lot, bukan oleh QC.
            if ($sequence > 1) {
                $stepId = (int) $db->query(
                    'SELECT id FROM quality_workflow_steps WHERE quality_workflow_id = ? AND sequence = ?',
                    [$workflowId, $sequence],
                )->getFirstRow('array')['id'];

                $db->table('quality_workflow_step_users')->insert([
                    'workflow_step_id' => $stepId,
                    'user_id'          => $this->qcUserId,
                    'created_at'       => $now,
                ]);
            }
        }
    }

    /**
     * Seorang pengguna berkedudukan QC, anggota kedua perusahaan fixture.
     *
     * Dibuat langsung, bukan lewat `EmployeeAccountService`: yang diuji berkas
     * ini adalah aritmetika tahap, dan fixture yang ikut menjalankan penerbitan
     * akun akan gagal karena sebab yang tidak ada hubungannya dengan itu.
     */
    private function addQcUser(): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $role = $db->table('roles')
            ->select('id')
            ->where('role_type', 'QC')
            ->where('deleted_at', null)
            ->get(1)->getFirstRow('array');

        $db->table('users')->insert([
            'role_id'    => (int) $role['id'],
            'username'   => 'CSSTEST-QC',
            'email'      => 'csstest-qc@example.test',
            'password'   => password_hash('x', PASSWORD_DEFAULT),
            'telp'       => '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $db->insertID();
    }

    /** @return array{0:int,1:int} id checkup dan id baris stok FG-nya */
    private function addCheckup(int $subconId, string $lot): array
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('employees')->insert([
            'code' => 'CSSTEST-EMP-' . $subconId, 'name' => 'CSSTEST Emp', 'position' => 'Operator',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $employeeId = (int) $db->insertID();

        $db->table('machines')->insert([
            'code' => 'CSSTEST-MCH-' . $subconId, 'name' => 'CSSTEST Machine',
            'created_by' => 1, 'updated_by' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $machineId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code' => 'CSSTEST-FG-' . $subconId, 'name' => 'CSSTEST FG', 'category' => 'FG',
            'quantity' => 0, 'status' => '1', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $productId = (int) $db->insertID();

        $db->table('main_product_details')->insert([
            'main_product_id' => $productId, 'subcon_id' => $subconId, 'quantity' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $stockId = (int) $db->insertID();

        $db->table('transactions')->insert([
            'code' => 'CSSTEST-TX-' . $subconId, 'name_sj' => 'CSSTEST', 'subcon_id' => $subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $transactionId = (int) $db->insertID();

        $db->table('checkups')->insert([
            'date_fix' => date('Y-m-d'), 'date_use' => date('Y-m-d'),
            'employee_id' => $employeeId, 'machine_id' => $machineId,
            'transaction_id' => $transactionId, 'product_id' => $stockId,
            'total_production' => 100, 'total_ok1' => 0, 'total_ng1' => 0,
            'status' => 0, 'lot_produksi' => $lot,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return [(int) $db->insertID(), $stockId];
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type = 'checkup_stage'");
        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'CSSTEST-%')");
        $db->query("DELETE FROM checkup_stages WHERE checkup_id IN (SELECT id FROM checkups WHERE lot_produksi LIKE 'CSSTEST-%')");
        $db->query("DELETE FROM checkups WHERE lot_produksi LIKE 'CSSTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'CSSTEST-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'CSSTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'CSSTEST-%'");
        $db->query("DELETE FROM machines WHERE code LIKE 'CSSTEST-%'");
        $db->query("DELETE FROM employees WHERE code LIKE 'CSSTEST-%'");
        $db->query("DELETE FROM quality_workflow_step_users WHERE workflow_step_id IN (SELECT id FROM quality_workflow_steps WHERE quality_workflow_id IN (SELECT id FROM quality_workflows WHERE name = 'CSSTEST Workflow'))");
        $db->query("DELETE FROM quality_workflow_steps WHERE quality_workflow_id IN (SELECT id FROM quality_workflows WHERE name = 'CSSTEST Workflow')");
        $db->query("DELETE FROM quality_workflows WHERE name = 'CSSTEST Workflow'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'CSSTEST-%'");
        $db->query("DELETE FROM users WHERE username = 'CSSTEST-QC'");
    }
}
