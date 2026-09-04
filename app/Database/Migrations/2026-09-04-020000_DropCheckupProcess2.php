<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Hapus izin `checkups.process2` (AUDIT_AND_REFACTOR.md §45).
 *
 * Izin ini dibuat `2026-06-30-000003_FixCheckupPermissions` untuk memisahkan
 * QC tahap 1->2 dari tahap 2->3. Pemisahan itu kini dipegang penugasan per
 * tahap (`quality_workflow_step_users`), yang sanggup menyatakan tahap keempat
 * dan seterusnya — sesuatu yang tidak dapat dilakukan dengan menambah nama izin
 * satu per satu.
 *
 * Membiarkannya jauh lebih berbahaya daripada menghapusnya: selama barisnya
 * ada, ia tetap dapat diberikan lewat layar Permissions, dan pemegangnya akan
 * mengira dirinya terbatas pada satu tahap padahal tidak ada satu pun kode yang
 * membacanya lagi.
 *
 * `AccessMapInstaller` sengaja tidak pernah menghapus baris `permissions` —
 * penghapusan memutus `role_permissions` lewat FK dan menghilangkan jejak layar
 * yang pernah ada. Pencabutan sebuah izin karena itu memang tempatnya di
 * migration tersendiri seperti ini, bukan sebagai efek samping pemasangan peta.
 */
final class DropCheckupProcess2 extends Migration
{
    public function up(): void
    {
        $permissionId = $this->permissionId();

        if ($permissionId === null) {
            return;
        }

        // Hibahnya lebih dulu — FK `role_permissions.permission_id` melarang
        // urutan sebaliknya.
        $this->db->table('role_permissions')->where('permission_id', $permissionId)->delete();
        $this->db->table('permissions')->where('id', $permissionId)->delete();

        log_message('info', '[QC] Izin checkups.process2 dihapus; tahap QC kini ditentukan penugasan.');
    }

    /**
     * Dipulihkan tanpa hibah: yang memegangnya dahulu ditentukan nama role yang
     * sudah tidak ada lagi.
     */
    public function down(): void
    {
        if ($this->permissionId() !== null) {
            return;
        }

        $menu = $this->db->table('menus')->select('id')->where('code', 'checkups')->get()->getRowArray();

        if ($menu === null) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('permissions')->insert([
            'menu_id'    => (int) $menu['id'],
            'name'       => 'process2',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function permissionId(): ?int
    {
        $row = $this->db->table('permissions p')
            ->select('p.id')
            ->join('menus m', 'm.id = p.menu_id')
            ->where('m.code', 'checkups')
            ->where('p.name', 'process2')
            ->get()
            ->getRowArray();

        return $row === null ? null : (int) $row['id'];
    }
}
