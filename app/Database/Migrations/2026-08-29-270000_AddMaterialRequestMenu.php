<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menu dan hak akses untuk layar Permintaan Material
 * (AUDIT_AND_REFACTOR.md §113, §114, §141).
 *
 * Port 13 membangun modelnya; layarnya belum ada, sehingga modul itu belum
 * dapat dipakai siapa pun. Menu dan permission-nya dibuat di sini.
 *
 * §141 meminta matriks hak akses yang jelas, dan pembagiannya mengikuti §28
 * serta §114:
 *
 *     create/edit/submit   SUBCON  — merekalah yang meminta (§28)
 *     approve              IRC     — merekalah yang menyetujui dan menerapkan MOQ (§114)
 *     view                 keduanya, dibatasi scope perusahaan (§5)
 *
 * Pemberian ke role dilakukan berdasarkan `role_type` hasil port 3, bukan nama
 * role yang bisa berbeda-beda antar lingkungan.
 */
final class AddMaterialRequestMenu extends Migration
{
    private const MENU_CODE = 'material_requests';

    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        // Idempotent: migration ini boleh dijalankan ulang tanpa menggandakan menu.
        $existing = $this->db->table('menus')->where('code', self::MENU_CODE)->get()->getFirstRow('array');

        if ($existing === null) {
            $this->db->table('menus')->insert([
                'name'       => 'Permintaan Material',
                'code'       => self::MENU_CODE,
                'route'      => 'material_requests.index',
                'icon'       => 'fas fa-clipboard-list',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $existing['id'];
        }

        $permissionIds = [];

        foreach (['view', 'create', 'edit', 'approve'] as $permission) {
            $row = $this->db->table('permissions')
                ->where('menu_id', $menuId)
                ->where('name', $permission)
                ->get()->getFirstRow('array');

            if ($row !== null) {
                $permissionIds[$permission] = (int) $row['id'];

                continue;
            }

            $this->db->table('permissions')->insert([
                'menu_id'    => $menuId,
                'name'       => $permission,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $permissionIds[$permission] = (int) $this->db->insertID();
        }

        $this->grant($permissionIds);
    }

    /**
     * Berikan hak sesuai peran (§141).
     *
     * @param array<string, int> $permissionIds
     */
    private function grant(array $permissionIds): void
    {
        $byRoleType = [
            // Subcon meminta (§28).
            'SUBCON'      => ['view', 'create', 'edit'],
            // IRC menyetujui dan menerapkan MOQ (§114).
            'PRINCIPAL'   => ['view', 'approve'],
            // §4: Super Admin mengelola sistem, dan tetap dapat melihat.
            'SUPER_ADMIN' => ['view', 'create', 'edit', 'approve'],
        ];

        foreach ($byRoleType as $roleType => $permissions) {
            $roles = $this->db->table('roles')
                ->select('id')
                ->where('role_type', $roleType)
                ->get()->getResultArray();

            if ($roles === []) {
                // §149: peran yang tidak ada tidak diarang-arang. Saat ini
                // memang belum ada role ber-`role_type = PRINCIPAL` — backfill
                // port 3 hanya mengenali admin, penjahit, dan admin_checkup*.
                //
                // Artinya §114 (persetujuan oleh IRC) belum punya pemiliknya.
                // Itu keputusan pemilik proyek: role mana yang mewakili
                // pengguna operasional PT IRC. Sampai ditetapkan, hanya
                // SUPER_ADMIN yang dapat menyetujui.
                log_message(
                    'warning',
                    "[Permission] Tidak ada role ber-role_type {$roleType}; hak akses Permintaan Material "
                    . 'untuk peran itu belum diberikan kepada siapa pun.',
                );

                continue;
            }

            foreach ($roles as $role) {
                foreach ($permissions as $permission) {
                    $this->db->query(
                        'INSERT INTO role_permissions (role_id, permission_id, created_at, updated_at)
                         VALUES (?, ?, NOW(), NOW())
                         ON CONFLICT DO NOTHING',
                        [(int) $role['id'], $permissionIds[$permission]],
                    );
                }
            }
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
            'DELETE FROM role_permissions WHERE permission_id IN (SELECT id FROM permissions WHERE menu_id = ?)',
            [$menuId],
        );
        $this->db->table('permissions')->where('menu_id', $menuId)->delete();
        $this->db->table('menus')->where('id', $menuId)->delete();
    }
}
