<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Siapa boleh menjalankan tahap QC yang mana (AUDIT_AND_REFACTOR.md §4, §45).
 *
 * ---------------------------------------------------------------------------
 * KENAPA BUKAN NAMA ROLE
 *
 * §4 berbunyi: pengguna QC "can only perform QC stages assigned to their
 * user/employee/company configuration" — PENUGASAN, bukan jenis pekerjaan.
 * Yang dipakai sebelum ini justru nama role: `admin_checkup2` untuk tahap
 * 1->2 lewat izin `checkups.process2`, `admin_checkup3` untuk tahap 2->3 lewat
 * `checkups.process`.
 *
 * Cara itu sudah tidak menegakkan apa pun: `checkup.php` membuka tombol Process
 * bila penggunanya punya salah satu dari kedua izin, dan tidak ada satu baris
 * pun di sisi server yang memeriksa tahap. Ia juga tidak dapat menampung
 * alurnya — port 10 membuat jumlah tahap berbeda-beda per perusahaan (§45),
 * sedangkan menambah tahap keempat lewat nama menuntut role baru, izin baru,
 * dan suntingan view, berulang untuk tahap kelima.
 *
 * Karena itu tahap ditempelkan ke pengguna, per baris `quality_workflow_steps`.
 * Yang tersisa pada izin `checkups.process` adalah artinya yang jujur: "orang
 * ini bertugas QC". Tahap mana dijawab di sini.
 * ---------------------------------------------------------------------------
 * TAHAP TANPA PETUGAS = TIDAK SEORANG PUN
 *
 * Sempat sebaliknya: tahap kosong dibiarkan terbuka bagi semua QC perusahaan
 * itu, supaya perusahaan yang belum menyetel tetap dapat bekerja. Kemudahan itu
 * membatalkan hal yang justru ingin dijamin — selama sebuah tahap belum disetel,
 * satu peran `qc` memang dapat menutup tahap mana pun. Pembagian per orang yang
 * hanya berlaku setelah seseorang ingat menyetelnya bukan pembagian.
 *
 * Sekarang daftar kosong berarti tidak seorang pun. Satu-satunya pengecualian
 * adalah **tahap pertama**: ia dicatat pelaksana produksi saat membuat lot
 * (`Checkup::store()`, `confirm(sequence: 1)`), bukan oleh QC — menuntut
 * penugasan di sana akan mengunci pembuatan lot bagi penjahit. Pengecualian itu
 * diletakkan DI SINI, bukan di pemanggilnya, supaya berlaku pada setiap jalur.
 *
 * Konsekuensinya harus terlihat, bukan mengejutkan: layar Alur QC menandai tahap
 * tanpa petugas dengan peringatan, dan `php spark access:audit` melaporkannya.
 * Lot yang berhenti karena tidak ada petugas adalah keadaan yang dapat dibaca,
 * bukan kemacetan tanpa sebab.
 *
 * Gerbang di sekelilingnya tetap: `checkups.process` harus dipegang, dan lot itu
 * harus milik perusahaan penggunanya (§5). Penugasan mempersempit, ia tidak
 * menggantikan keduanya.
 * ---------------------------------------------------------------------------
 * BERTAHAN MELINTASI REVISI ALUR
 *
 * `QualityWorkflowService::revise()` tidak menyunting tahap, melainkan
 * menerbitkan alur baru berisi baris tahap yang baru (§90) — id lamanya tetap
 * dirujuk catatan QC yang sudah terjadi. Penugasan menunjuk id tahap, jadi
 * tanpa penanganan khusus setiap revisi akan menghapus seluruh pembagian tugas
 * dan diam-diam membuka semua tahap.
 *
 * `carryForward()` memindahkannya, dicocokkan lewat `sequence`. Tahap yang
 * hilang pada revisi baru kehilangan petugasnya — memang begitu seharusnya.
 * ---------------------------------------------------------------------------
 */
final class QcStageAssignmentService extends BaseService
{
    private readonly BaseConnection $db;

    public function __construct(
        LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        parent::__construct($logger);

        $this->db = $db ?? db_connect();
    }

    // ------------------------------------------------------------- membaca

    /**
     * Id pengguna yang ditugaskan pada satu tahap.
     *
     * Pengguna terhapus tidak ikut: ia tidak dapat masuk, dan menampilkannya
     * sebagai petugas hanya membuat daftar tugas berbohong.
     *
     * @return list<int>
     */
    public function assigneesOf(int $stepId): array
    {
        $rows = $this->db->table('quality_workflow_step_users a')
            ->select('a.user_id')
            ->join('users u', 'u.id = a.user_id')
            ->where('a.workflow_step_id', $stepId)
            ->where('u.deleted_at', null)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['user_id'], $rows);
    }

    /**
     * Petugas seluruh tahap sebuah alur, sekaligus.
     *
     * Dipakai layar penyunting dan layar checkup, keduanya membutuhkan seluruh
     * tahap — menanyakannya satu per satu berarti satu query per tahap pada
     * tiap pemuatan.
     *
     * @return array<int, list<int>> step id => id pengguna
     */
    public function assigneesOfWorkflow(int $workflowId): array
    {
        $rows = $this->db->table('quality_workflow_step_users a')
            ->select('a.workflow_step_id, a.user_id')
            ->join('quality_workflow_steps s', 's.id = a.workflow_step_id')
            ->join('users u', 'u.id = a.user_id')
            ->where('s.quality_workflow_id', $workflowId)
            ->where('u.deleted_at', null)
            ->get()
            ->getResultArray();

        $byStep = [];

        foreach ($rows as $row) {
            $byStep[(int) $row['workflow_step_id']][] = (int) $row['user_id'];
        }

        return $byStep;
    }

    /**
     * Tahap-tahap yang ditugaskan kepada satu pengguna.
     *
     * @return list<int> id tahap
     */
    public function stepsOfUser(int $userId): array
    {
        $rows = $this->db->table('quality_workflow_step_users')
            ->select('workflow_step_id')
            ->where('user_id', $userId)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['workflow_step_id'], $rows);
    }

    // ----------------------------------------------------------- memutuskan

    /**
     * Bolehkah pengguna ini menjalankan tahap itu?
     *
     * Tahap tanpa petugas TIDAK terbuka — kecuali tahap pertama; lihat docblock
     * kelas. Pengguna tanpa identitas tidak pernah boleh: seorang tamu bukan
     * "siapa pun", ia bukan siapa-siapa.
     */
    public function mayPerform(int $stepId, ?int $userId, ?int $sequence = null): bool
    {
        $assignees = $this->assigneesOf($stepId);

        if ($assignees !== []) {
            // Aktor tanpa identitas tidak pernah menjadi anggota daftar, jadi
            // `null` gugur di sini tanpa perlu penjagaan tersendiri.
            return $userId !== null && in_array($userId, $assignees, true);
        }

        // `sequence` boleh tidak dikirim pemanggil yang sudah memegangnya;
        // dicari sendiri supaya pengecualian tahap pertama tidak bergantung
        // pada kedisiplinan setiap pemanggil.
        $sequence ??= $this->sequenceOfStep($stepId);

        // Tahap pertama terbuka, termasuk bagi pemanggil tanpa identitas.
        // Identitas di sana dijaga tempat lain: rutenya berada di belakang
        // filter `auth`, dan lot dibuat oleh perusahaan pemiliknya sendiri.
        // Yang memanggil tanpa aktor adalah seeder dan pengujian, dan menolak
        // mereka berarti menuntut konfigurasi QC hanya untuk mencatat produksi.
        return $sequence === 1;
    }

    /**
     * Gerbangnya, sebagai penolakan yang menjelaskan diri.
     *
     * Dua sebab penolakan dibedakan, karena tindak lanjutnya berbeda: yang satu
     * berarti "ini bukan bagianmu", yang lain berarti "belum ada yang mengatur
     * bagian ini". Menyamakan keduanya membuat orang mencari kesalahan pada
     * dirinya padahal yang kurang adalah konfigurasi (§107).
     *
     * @throws BusinessRuleException
     */
    public function assertMayPerform(int $stepId, ?int $userId, string $stageName = ''): void
    {
        if ($this->mayPerform($stepId, $userId)) {
            return;
        }

        $label = $stageName === '' ? 'tahap ini' : "tahap \"{$stageName}\"";

        $message = $this->assigneesOf($stepId) === []
            ? "Belum ada petugas untuk {$label}. Tetapkan petugasnya di layar Alur QC "
              . 'sebelum tahap ini dapat dijalankan.'
            : "Anda tidak ditugaskan pada {$label}. Petugasnya diatur di layar Alur QC.";

        throw BusinessRuleException::ruleViolation(
            rule: $message,
            context: ['workflow_step_id' => $stepId, 'user_id' => $userId],
        );
    }

    private function sequenceOfStep(int $stepId): ?int
    {
        $row = $this->db->table('quality_workflow_steps')
            ->select('sequence')
            ->where('id', $stepId)
            ->get()
            ->getRowArray();

        return $row === null ? null : (int) $row['sequence'];
    }

    /**
     * Tahap yang akan menghentikan lot, per PERUSAHAAN.
     *
     * Ditelusuri dari daftar perusahaan, bukan dari daftar tahap — dan
     * perbedaannya menentukan. Alur bawaan (`subcon_id` null) tidak dapat punya
     * petugas sama sekali: ia milik bersama, dan menugaskan seseorang di sana
     * akan menggerbangi lot perusahaan lain. Melaporkan tahapnya sebagai
     * "belum ditugaskan" berarti meminta orang melakukan hal yang mustahil.
     *
     * Yang benar-benar bermasalah adalah perusahaan yang MEMAKAI alur bawaan:
     * lotnya akan berhenti di tahap kedua, dan satu-satunya jalan keluarnya
     * bukan menugaskan petugas melainkan menyusun alurnya sendiri. Itulah yang
     * dikatakan di sini.
     *
     * Tahap pertama dikecualikan — ia dicatat pelaksana produksi.
     *
     * @return list<array{company:string, sequence:int|null, stage_name:string, hint:string}>
     */
    public function unassignedStages(): array
    {
        $problems = [];

        $subcons = $this->db->table('subcons')
            ->select('id, name')
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($subcons as $subcon) {
            $subconId = (int) $subcon['id'];

            $own = $this->db->table('quality_workflows')
                ->select('id')
                ->where('subcon_id', $subconId)
                ->where('status', 'active')
                ->get()
                ->getRowArray();

            if ($own === null) {
                $problems[] = [
                    'company'    => (string) $subcon['name'],
                    'sequence'   => null,
                    'stage_name' => 'memakai alur bawaan',
                    'hint'       => 'susun alur QC sendiri agar petugasnya dapat ditetapkan',
                ];

                continue;
            }

            $rows = $this->db->query(
                "SELECT s.sequence, s.stage_name
                   FROM quality_workflow_steps s
                  WHERE s.quality_workflow_id = ?
                    AND s.sequence > 1
                    AND NOT EXISTS (
                          SELECT 1 FROM quality_workflow_step_users a
                            JOIN users u ON u.id = a.user_id
                           WHERE a.workflow_step_id = s.id AND u.deleted_at IS NULL
                    )
                  ORDER BY s.sequence",
                [(int) $own['id']],
            )->getResultArray();

            foreach ($rows as $row) {
                $problems[] = [
                    'company'    => (string) $subcon['name'],
                    'sequence'   => (int) $row['sequence'],
                    'stage_name' => (string) $row['stage_name'],
                    'hint'       => 'tetapkan petugasnya di layar Alur QC',
                ];
            }
        }

        return $problems;
    }

    // ------------------------------------------------------------- menulis

    /**
     * Tetapkan petugas satu tahap — daftar yang diberikan menjadi daftar yang
     * berlaku, bukan tambahan atasnya.
     *
     * Pengguna yang tidak berhak menjadi petugas perusahaan itu dibuang diam
     * daripada menggagalkan penyimpanan seluruh alur: daftar pilihan di layar
     * memang sudah dibatasi, jadi kemunculannya di sini berarti data yang
     * usang, bukan niat.
     *
     * @param list<int> $userIds
     */
    public function assign(int $stepId, array $userIds, ?int $actorId = null): int
    {
        $subconId = $this->subconOfStep($stepId);
        $eligible = array_column($this->candidatesFor($subconId), 'id');

        $userIds = array_values(array_unique(array_filter(
            array_map('intval', $userIds),
            static fn (int $id): bool => in_array($id, $eligible, true),
        )));

        $this->db->table('quality_workflow_step_users')->where('workflow_step_id', $stepId)->delete();

        if ($userIds === []) {
            return 0;
        }

        $now   = date('Y-m-d H:i:s');
        $batch = [];

        foreach ($userIds as $userId) {
            $batch[] = [
                'workflow_step_id' => $stepId,
                'user_id'          => $userId,
                'created_by'       => $actorId,
                'created_at'       => $now,
            ];
        }

        $this->db->table('quality_workflow_step_users')->insertBatch($batch);

        return count($batch);
    }

    /**
     * Pindahkan penugasan dari alur lama ke alur baru, dicocokkan `sequence`.
     *
     * Dipanggil `QualityWorkflowService::revise()`. Tanpa ini, menyunting nama
     * satu tahap saja sudah cukup untuk membuka seluruh tahap bagi semua QC —
     * kegagalan yang tidak menampakkan diri sampai seseorang menekan tombol
     * yang seharusnya bukan miliknya.
     */
    public function carryForward(int $fromWorkflowId, int $toWorkflowId, ?int $actorId = null): int
    {
        $existing = $this->assigneesOfWorkflow($fromWorkflowId);

        if ($existing === []) {
            return 0;
        }

        $oldBySequence = $this->stepsBySequence($fromWorkflowId);
        $newBySequence = $this->stepsBySequence($toWorkflowId);

        $now     = date('Y-m-d H:i:s');
        $batch   = [];
        $dropped = 0;

        foreach ($oldBySequence as $sequence => $oldStepId) {
            $userIds = $existing[$oldStepId] ?? [];

            if ($userIds === []) {
                continue;
            }

            if (! isset($newBySequence[$sequence])) {
                // Tahapnya dihapus pada revisi ini. Petugasnya ikut hilang —
                // itu memang akibat yang benar, tetapi cukup penting untuk
                // dicatat: seseorang kehilangan tugasnya tanpa diberi tahu.
                $dropped += count($userIds);

                continue;
            }

            foreach ($userIds as $userId) {
                $batch[] = [
                    'workflow_step_id' => $newBySequence[$sequence],
                    'user_id'          => $userId,
                    'created_by'       => $actorId,
                    'created_at'       => $now,
                ];
            }
        }

        if ($batch !== []) {
            $this->db->table('quality_workflow_step_users')->insertBatch($batch);
        }

        if ($dropped > 0) {
            $this->logger->warning(
                "[QC] Revisi alur {$toWorkflowId} menghapus tahap yang masih berpetugas; "
                . "{$dropped} penugasan tidak terbawa.",
            );
        }

        return count($batch);
    }

    // ------------------------------------------------------------ kandidat

    /**
     * Orang yang boleh ditugaskan sebagai QC pada perusahaan ini.
     *
     * Diambil dari `employees`, bukan langsung dari `users`: yang dipilih di
     * layar Alur QC adalah NAMA ORANG, dan orang di jalur ini didata sebagai
     * karyawan. Sebelumnya daftar ini berisi username, sehingga ada dua daftar
     * orang yang harus dijaga agar sinkron — dan "Dewi Lestari, QC Inspector"
     * pada satu daftar tidak dapat dipastikan orang yang sama dengan `qc1.wki`
     * pada daftar lainnya.
     *
     * `id` yang dikembalikan tetap **id pengguna**, karena itulah yang
     * digerbangi `CheckupStageService::confirm()` — yang diperiksa adalah siapa
     * yang sedang masuk. Yang berganti hanya labelnya.
     *
     * Syaratnya tiga, dan ketiganya diperlukan: karyawan perusahaan itu, punya
     * akun login, dan akunnya berkedudukan QC serta beranggotakan aktif di
     * perusahaan yang sama (§5).
     *
     * Alur bawaan (`subcon_id` null) tidak punya kandidat: ia dipakai bersama
     * oleh setiap subcon yang belum punya alur sendiri, sehingga menugaskan
     * seseorang di sana akan menggerbangi lot perusahaan lain juga.
     *
     * @return list<array{id:int, username:string}> `username` berisi nama karyawan
     */
    public function candidatesFor(?int $subconId): array
    {
        if ($subconId === null) {
            return [];
        }

        $rows = $this->db->table('employees e')
            ->select('e.user_id AS id, e.name, e.code')
            ->join('users u', 'u.id = e.user_id')
            ->join('roles r', 'r.id = u.role_id')
            ->join('subcon_users su', 'su.user_id = u.id')
            ->where('e.subcon_id', $subconId)
            ->where('e.deleted_at', null)
            ->where('e.user_id IS NOT NULL', null, false)
            ->where('r.role_type', CompanyScopeService::ROLE_QC)
            ->where('r.deleted_at', null)
            ->where('su.subcon_id', $subconId)
            ->where('su.status', 'active')
            ->where('u.deleted_at', null)
            ->orderBy('e.name', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(
            static fn (array $r): array => [
                'id'       => (int) $r['id'],
                'username' => $r['name'] . ' (' . $r['code'] . ')',
            ],
            $rows,
        );
    }

    /**
     * Penugasan yang petugasnya sudah tidak berhak — pindah perusahaan,
     * berganti peran, atau dihapus. Dipakai `php spark access:audit`.
     *
     * @return list<array{username:string, stage_name:string, subcon_id:int|null}>
     */
    public function staleAssignments(): array
    {
        $rows = $this->db->table('quality_workflow_step_users a')
            ->select('u.username, s.stage_name, w.subcon_id')
            ->join('quality_workflow_steps s', 's.id = a.workflow_step_id')
            ->join('quality_workflows w', 'w.id = s.quality_workflow_id')
            ->join('users u', 'u.id = a.user_id')
            ->join('roles r', 'r.id = u.role_id', 'left')
            ->join('subcon_users su', 'su.user_id = u.id AND su.subcon_id = w.subcon_id', 'left')
            ->groupStart()
                ->where('u.deleted_at IS NOT NULL', null, false)
                ->orWhere('r.role_type !=', CompanyScopeService::ROLE_QC)
                ->orWhere('r.role_type IS NULL', null, false)
                ->orWhere('su.id IS NULL', null, false)
                ->orWhere('su.status !=', 'active')
            ->groupEnd()
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): array => [
            'username'   => (string) $r['username'],
            'stage_name' => (string) $r['stage_name'],
            'subcon_id'  => $r['subcon_id'] === null ? null : (int) $r['subcon_id'],
        ], $rows);
    }

    // ------------------------------------------------------------- bantuan

    /** @return array<int, int> sequence => step id */
    private function stepsBySequence(int $workflowId): array
    {
        $rows = $this->db->table('quality_workflow_steps')
            ->select('id, sequence')
            ->where('quality_workflow_id', $workflowId)
            ->get()
            ->getResultArray();

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['sequence']] = (int) $row['id'];
        }

        return $map;
    }

    private function subconOfStep(int $stepId): ?int
    {
        $row = $this->db->table('quality_workflow_steps s')
            ->select('w.subcon_id')
            ->join('quality_workflows w', 'w.id = s.quality_workflow_id')
            ->where('s.id', $stepId)
            ->get()
            ->getRowArray();

        return $row === null || $row['subcon_id'] === null ? null : (int) $row['subcon_id'];
    }
}
