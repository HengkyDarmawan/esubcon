<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Menerbitkan dan mencabut akun login seorang karyawan
 * (AUDIT_AND_REFACTOR.md §4, §5).
 *
 * ---------------------------------------------------------------------------
 * MASALAH YANG DISELESAIKAN
 *
 * Menambah seorang QC hari ini menuntut SUPER_ADMIN dan dua layar berbeda:
 * layar Users untuk membuat akunnya, lalu layar Company → Subcon Users untuk
 * menempatkannya di perusahaan. Yang pertama saja tidak cukup — `User::create()`
 * tidak membuat baris `subcon_users` sama sekali, dan `Auth::attemptLogin()`
 * menolak pengguna tanpa perusahaan. Akun yang dibuat setengah jalan karena itu
 * TIDAK DAPAT LOGIN, tanpa satu pun pesan yang menjelaskan sebabnya.
 *
 * Kelas ini menjadikannya satu tindakan: satu karyawan, satu akun, satu
 * keanggotaan — atau tidak sama sekali.
 * ---------------------------------------------------------------------------
 * KENAPA `role_id` TIDAK PERNAH DITERIMA DARI LUAR
 *
 * Yang memakai layar ini adalah PRINCIPAL, bukan SUPER_ADMIN. Menerima `role_id`
 * dari permintaan berarti ia dapat menerbitkan akun ber-peran SUPER_ADMIN — dan
 * dengan itu memberi dirinya sendiri seluruh katalog izin lewat pintu samping.
 * Perannya karena itu ditentukan DI SINI: selalu peran ber-`role_type` QC,
 * dicari saat pemanggilan.
 *
 * Batas itu tidak dapat dilonggarkan lewat konfigurasi. Bila kelak perlu
 * menerbitkan peran lain, itu keputusan tersendiri yang layak ditulis
 * terang-terangan, bukan celah yang dibiarkan menganga sejak awal.
 * ---------------------------------------------------------------------------
 */
final class EmployeeAccountService extends BaseService
{
    private readonly BaseConnection $db;

    public function __construct(
        LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        parent::__construct($logger);

        $this->db = $db ?? db_connect();
    }

    /**
     * Terbitkan akun login untuk seorang karyawan.
     *
     * @return int id pengguna yang dibuat
     *
     * @throws BusinessRuleException
     */
    public function grantLogin(
        int $employeeId,
        string $username,
        string $email,
        string $password,
        ?string $phone = null,
        ?int $actorId = null,
    ): int {
        $employee = $this->employeeOrFail($employeeId);

        if ($employee['user_id'] !== null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Karyawan ini sudah punya akun login.',
                context: ['employee_id' => $employeeId],
            );
        }

        // Tanpa perusahaan, `subcon_users` tidak dapat dibuat dan akunnya tidak
        // akan bisa login. Ditolak di sini, bukan dibiarkan menjadi akun mati.
        if ($employee['subcon_id'] === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Tentukan perusahaan karyawan ini lebih dulu; akun login menempel pada perusahaan.',
                context: ['employee_id' => $employeeId],
            );
        }

        $username = trim($username);
        $email    = trim($email);

        $this->assertAvailable($username, $email);

        if (strlen($password) < 6) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Kata sandi minimal 6 karakter.',
                context: ['employee_id' => $employeeId],
            );
        }

        $roleId = $this->qcRoleId();
        $now    = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            $this->db->table('users')->insert([
                'role_id'    => $roleId,
                'username'   => $username,
                'email'      => $email,
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'telp'       => $phone === null || trim($phone) === '' ? '0' : trim($phone),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);
            $userId = (int) $this->db->insertID();

            // Tepat satu keanggotaan. Lebih dari satu membuat
            // `CompanyScopeService::resolve()` memaksa `subcon_id = null` dan
            // memperlakukan penggunanya sebagai tidak berhak — gagal tertutup,
            // dan tanpa pesan apa pun.
            $this->db->table('subcon_users')->insert([
                'user_id'    => $userId,
                'subcon_id'  => (int) $employee['subcon_id'],
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->db->table('employees')->where('id', $employeeId)->update([
                'user_id'    => $userId,
                'updated_by' => $actorId,
                'updated_at' => $now,
            ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::auditService()->record(
            action: 'EMPLOYEE_LOGIN_GRANTED',
            entityType: 'employee',
            entityId: $employeeId,
            before: null,
            after: ['user_id' => $userId, 'username' => $username, 'role_id' => $roleId],
            userId: $actorId,
            subconId: (int) $employee['subcon_id'],
        );

        return $userId;
    }

    /**
     * Cabut akun login seorang karyawan.
     *
     * Akunnya ditandai terhapus, keanggotaannya dilepas, dan penugasan tahap
     * QC-nya dicabut. Yang terakhir itu penting: penugasan yang tertinggal pada
     * akun mati membuat sebuah tahap TAMPAK berpetugas padahal tidak seorang pun
     * dapat mengerjakannya, dan lot berikutnya berhenti tanpa sebab yang
     * terlihat.
     *
     * Barisnya sendiri tidak dihapus keras — `checkup_stages.confirmed_by`
     * menunjuk ke sana, dan §64 melarang penghapusan yang memutus jejak.
     *
     * @return list<string> tahap yang menjadi TANPA petugas karena pencabutan ini
     */
    public function revokeLogin(int $employeeId, ?int $actorId = null): array
    {
        $employee = $this->employeeOrFail($employeeId);

        if ($employee['user_id'] === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Karyawan ini tidak punya akun login.',
                context: ['employee_id' => $employeeId],
            );
        }

        $userId = (int) $employee['user_id'];
        $now    = date('Y-m-d H:i:s');

        // Dicari SEBELUM penugasannya dilepas — sesudahnya, keterangan ini
        // sudah tidak dapat dipulihkan.
        $orphaned = $this->stagesLeftWithoutAssignee($userId);

        $this->db->transBegin();

        try {
            $this->db->table('quality_workflow_step_users')->where('user_id', $userId)->delete();
            $this->db->table('subcon_users')->where('user_id', $userId)->delete();

            $this->db->table('users')->where('id', $userId)->update([
                'deleted_at' => $now,
                'updated_at' => $now,
            ]);

            $this->db->table('employees')->where('id', $employeeId)->update([
                'user_id'    => null,
                'updated_by' => $actorId,
                'updated_at' => $now,
            ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::auditService()->record(
            action: 'EMPLOYEE_LOGIN_REVOKED',
            entityType: 'employee',
            entityId: $employeeId,
            before: ['user_id' => $userId],
            after: ['stages_left_unassigned' => $orphaned],
            userId: $actorId,
            subconId: $employee['subcon_id'] === null ? null : (int) $employee['subcon_id'],
        );

        if ($orphaned !== []) {
            $this->logger->warning(
                '[QC] Pencabutan akun karyawan #' . $employeeId . ' membuat tahap berikut tanpa petugas: '
                . implode(', ', $orphaned),
            );
        }

        return $orphaned;
    }

    // ------------------------------------------------------------- bantuan

    /**
     * Tahap yang akan kehilangan SELURUH petugasnya bila pengguna ini dicabut.
     *
     * @return list<string>
     */
    private function stagesLeftWithoutAssignee(int $userId): array
    {
        $rows = $this->db->query(
            'SELECT s.stage_name, sc.name AS company
               FROM quality_workflow_step_users a
               JOIN quality_workflow_steps s ON s.id = a.workflow_step_id
               JOIN quality_workflows w ON w.id = s.quality_workflow_id
               LEFT JOIN subcons sc ON sc.id = w.subcon_id
              WHERE a.user_id = ?
                AND w.status = \'active\'
                AND (SELECT COUNT(*) FROM quality_workflow_step_users x
                      WHERE x.workflow_step_id = a.workflow_step_id) = 1',
            [$userId],
        )->getResultArray();

        return array_map(
            static fn (array $r): string => ($r['company'] ?? 'bawaan') . ' — ' . $r['stage_name'],
            $rows,
        );
    }

    private function assertAvailable(string $username, string $email): void
    {
        if ($username === '' || $email === '') {
            throw BusinessRuleException::ruleViolation(
                rule: 'Username dan email wajib diisi untuk akun login.',
                context: [],
            );
        }

        // Termasuk yang sudah terhapus: `users.username` tetap menempati
        // namanya, dan akun yang dipulihkan kelak akan bentrok.
        foreach (['username' => $username, 'email' => $email] as $column => $value) {
            $taken = $this->db->table('users')->where($column, $value)->countAllResults() > 0;

            if ($taken) {
                throw BusinessRuleException::ruleViolation(
                    rule: ucfirst($column) . " `{$value}` sudah dipakai akun lain.",
                    context: [$column => $value],
                );
            }
        }
    }

    /**
     * Peran yang diterbitkan — selalu QC, tidak pernah dari permintaan.
     *
     * @throws BusinessRuleException
     */
    private function qcRoleId(): int
    {
        $row = $this->db->table('roles')
            ->select('id')
            ->where('role_type', CompanyScopeService::ROLE_QC)
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get(1)
            ->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Belum ada peran berjenis QC di sistem ini. Buat perannya lebih dulu.',
                context: [],
            );
        }

        return (int) $row['id'];
    }

    /** @return array<string, mixed> */
    private function employeeOrFail(int $employeeId): array
    {
        $row = $this->db->table('employees')
            ->where('id', $employeeId)
            ->where('deleted_at', null)
            ->get()
            ->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Karyawan #{$employeeId} tidak ditemukan.",
                context: ['employee_id' => $employeeId],
            );
        }

        return $row;
    }
}
