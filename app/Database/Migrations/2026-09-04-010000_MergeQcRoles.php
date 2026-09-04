<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Services\CompanyScopeService;
use CodeIgniter\Database\Migration;

/**
 * Satukan `admin_checkup2` dan `admin_checkup3` menjadi satu role `qc`
 * (AUDIT_AND_REFACTOR.md §4).
 *
 * Kedua role itu lahir untuk membedakan tahap QC, dan pembedaan itu kini
 * dipegang `quality_workflow_step_users` — per perusahaan, per tahap, sebanyak
 * apa pun tahapnya. Yang tersisa pada nama role hanyalah kesempatan salah
 * pilih: dua role kembar dengan hak yang identik, yang artinya harus diingat
 * di luar kepala saat membuat pengguna baru.
 *
 * Migration `2026-09-04-000000_CreateQcStageAssignments` sudah lebih dulu
 * membaca kedua role itu untuk memasang penugasan tahapnya. Urutannya penting:
 * sesudah penggabungan di bawah, keterangan "siapa tahap berapa" tidak lagi
 * dapat dipulihkan dari role.
 *
 * ---------------------------------------------------------------------------
 * ROLE LAMA DI-SOFT DELETE, TIDAK DIHAPUS
 *
 * `log_histories` dan `audit_logs` menyimpan jejak yang menyebut role tersebut,
 * dan §64 melarang penghapusan yang memutus jejak. Baris rolenya tetap ada,
 * hanya tidak lagi dapat dipilih — dan `AccessMapInstaller` mengabaikan role
 * ber-`deleted_at`, sehingga keduanya juga tidak akan menerima hibah lagi.
 * ---------------------------------------------------------------------------
 */
final class MergeQcRoles extends Migration
{
    private const LEGACY = ['admin_checkup2', 'admin_checkup3'];
    private const TARGET = 'qc';

    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        $legacyIds = $this->roleIds(self::LEGACY);

        if ($legacyIds === []) {
            // Database baru yang tidak pernah memakai role lama. Role `qc`
            // tetap dibuat supaya seluruh jalur berakhir pada bentuk yang sama.
            $this->ensureTargetRole($now);

            return;
        }

        $targetId = $this->ensureTargetRole($now);

        // Pengguna lebih dulu: role tanpa pengguna aman di-soft delete, role
        // dengan pengguna yang masih menunjuknya tidak.
        $this->db->table('users')
            ->whereIn('role_id', $legacyIds)
            ->update(['role_id' => $targetId, 'updated_at' => $now]);

        $this->copyGrants($legacyIds, $targetId, $now);

        $this->db->table('roles')
            ->whereIn('id', $legacyIds)
            ->where('deleted_at', null)
            ->update(['deleted_at' => $now, 'updated_at' => $now]);

        log_message('info', '[QC] Role admin_checkup2/3 digabung menjadi `qc` (id ' . $targetId . ').');
    }

    /**
     * Hibah role lama disalin ke `qc` supaya keadaan tidak melompat di tengah
     * migration. `ApplyAccessMap` yang berjalan sesudahnya akan menyusunnya
     * ulang dari peta — tetapi sampai saat itu, pengguna yang sudah dipindahkan
     * tetap dapat bekerja.
     *
     * @param list<int> $legacyIds
     */
    private function copyGrants(array $legacyIds, int $targetId, string $now): void
    {
        $rows = $this->db->table('role_permissions')
            ->select('permission_id')
            ->whereIn('role_id', $legacyIds)
            ->groupBy('permission_id')
            ->get()
            ->getResultArray();

        $existing = array_column(
            $this->db->table('role_permissions')
                ->select('permission_id')
                ->where('role_id', $targetId)
                ->get()
                ->getResultArray(),
            'permission_id',
        );
        $existing = array_flip(array_map('intval', $existing));

        $batch = [];

        foreach ($rows as $row) {
            $permissionId = (int) $row['permission_id'];

            if (isset($existing[$permissionId])) {
                continue;
            }

            $batch[] = [
                'role_id'       => $targetId,
                'permission_id' => $permissionId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        if ($batch !== []) {
            $this->db->table('role_permissions')->insertBatch($batch);
        }

        $this->db->table('role_permissions')->whereIn('role_id', $legacyIds)->delete();
    }

    private function ensureTargetRole(string $now): int
    {
        $row = $this->db->table('roles')
            ->select('id')
            ->where('name', self::TARGET)
            ->get()
            ->getRowArray();

        if ($row !== null) {
            $this->db->table('roles')->where('id', $row['id'])->update([
                'role_type'  => CompanyScopeService::ROLE_QC,
                'deleted_at' => null,
                'updated_at' => $now,
            ]);

            return (int) $row['id'];
        }

        $this->db->table('roles')->insert([
            'name'       => self::TARGET,
            'role_type'  => CompanyScopeService::ROLE_QC,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * @param  list<string> $names
     * @return list<int>
     */
    private function roleIds(array $names): array
    {
        $rows = $this->db->table('roles')
            ->select('id')
            ->whereIn('name', $names)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['id'], $rows);
    }

    /**
     * Membangkitkan kembali role kembar berarti menebak siapa tahap berapa dari
     * penugasan yang sudah berdiri sendiri — dan tebakan itu akan salah untuk
     * alur yang sementara ini bertambah tahapnya. Yang dipulihkan karena itu
     * hanya keberadaan rolenya; penugasan tahap tetap yang berlaku.
     */
    public function down(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('roles')
            ->whereIn('name', self::LEGACY)
            ->update(['deleted_at' => null, 'updated_at' => $now]);
    }
}
