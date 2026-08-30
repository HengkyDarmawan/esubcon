<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menu dan hak akses untuk Jejak Audit dan Telusur Dokumen
 * (AUDIT_AND_REFACTOR.md §4, §5, §65, §69, §141).
 *
 * Keduanya sudah tercatat lengkap sejak port 12 dan 13, tetapi tidak ada satu
 * layar pun yang dapat membacanya: `historyFor()` menuntut nomor dokumennya
 * diketahui lebih dulu, dan `trace()` hanya dipanggil dari satu layar schedule
 * serta satu perintah CLI.
 *
 * **Haknya hanya `view`, dan sengaja tidak ada yang lain.** Jejak audit adalah
 * catatan yang tidak boleh disunting maupun dihapus (§66, §73) — menyediakan
 * izin `edit` atau `delete` untuknya berarti membuka pintu yang seharusnya tidak
 * ada, sekalipun tidak ada kode yang memakainya hari ini.
 *
 * Diberikan kepada sisi pemberi kerja saja. `audit_logs.subcon_id` jarang
 * terisi — sebagian besar pemanggil `record()` tidak menyebutkannya — sehingga
 * menyaring per perusahaan akan menyembunyikan hampir seluruh jejaknya dari
 * subcon sekaligus membocorkan sisanya. §4 menempatkan "audit visibility" pada
 * SUPER_ADMIN; §5 menuntut gagal tertutup.
 */
final class AddAuditLogMenu extends Migration
{
    private const MENU_CODE = 'audit_logs';

    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        // Idempotent: boleh dijalankan ulang tanpa menggandakan menu.
        $existing = $this->db->table('menus')->where('code', self::MENU_CODE)->get()->getFirstRow('array');

        if ($existing === null) {
            $this->db->table('menus')->insert([
                'name'       => 'Jejak Audit',
                'code'       => self::MENU_CODE,
                'route'      => 'audit_logs.index',
                'icon'       => 'fas fa-history',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $existing['id'];
        }

        $permission = $this->db->table('permissions')
            ->where('menu_id', $menuId)
            ->where('name', 'view')
            ->get()->getFirstRow('array');

        if ($permission === null) {
            $this->db->table('permissions')->insert([
                'menu_id'    => $menuId,
                'name'       => 'view',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $permissionId = (int) $this->db->insertID();
        } else {
            $permissionId = (int) $permission['id'];
        }

        $this->grant($permissionId);
    }

    /**
     * Berikan kepada role yang SELURUH penggunanya bernaung di subcon utama.
     *
     * Syarat yang sama dengan port 29, dan alasannya sama pula:
     * `role_permissions` memberi hak kepada ROLE, bukan kepada pengguna. Satu
     * saja penggunanya di subcon lain, maka jejak audit seluruh perusahaan
     * terbuka baginya (§5).
     *
     * Gerbang di `AuditLog::denyUnlessCrossCompany()` tetap ada dan diperiksa
     * saat dipakai — pemberian di sini adalah snapshot, dan keanggotaan
     * perusahaan dapat berubah setiap saat (port 29.2).
     */
    private function grant(int $permissionId): void
    {
        $roles = $this->db->query(
            "SELECT u.role_id
               FROM users u
               LEFT JOIN subcon_users su ON su.user_id = u.id
               LEFT JOIN subcons s       ON s.id = su.subcon_id
              WHERE u.deleted_at IS NULL
              GROUP BY u.role_id
             HAVING COUNT(*) = COUNT(*) FILTER (WHERE s.main = 1)"
        )->getResultArray();

        if ($roles === []) {
            log_message(
                'warning',
                '[Permission] Tidak ada role yang seluruh penggunanya bernaung di subcon utama; '
                . 'hak melihat Jejak Audit belum diberikan kepada siapa pun.',
            );

            return;
        }

        foreach ($roles as $role) {
            $this->db->query(
                'INSERT INTO role_permissions (role_id, permission_id, created_at, updated_at)
                 VALUES (?, ?, NOW(), NOW())
                 ON CONFLICT DO NOTHING',
                [(int) $role['role_id'], $permissionId],
            );
        }
    }

    public function down(): void
    {
        $menu = $this->db->table('menus')->where('code', self::MENU_CODE)->get()->getFirstRow('array');

        if ($menu === null) {
            return;
        }

        $menuId = (int) $menu['id'];

        $this->db->query(
            'DELETE FROM role_permissions WHERE permission_id IN
                 (SELECT id FROM permissions WHERE menu_id = ?)',
            [$menuId],
        );
        $this->db->table('permissions')->where('menu_id', $menuId)->delete();
        $this->db->table('menus')->where('id', $menuId)->delete();
    }
}
