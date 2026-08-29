<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menu dan hak akses untuk layar Alur QC (AUDIT_AND_REFACTOR.md §45, §141).
 *
 * §45 membolehkan tiap subcon punya alur pemeriksaan sendiri, dan port 10
 * memindahkan bentuknya ke data. Tetapi alur hanya lahir dari seeder: mengubah
 * jumlah atau nama tahapnya berarti menyunting database dengan tangan.
 * Kemampuan yang tidak dapat dicapai siapa pun sama saja dengan tidak ada.
 *
 * Pembagian haknya mengikuti §141 dan sifat datanya: alur QC adalah **master
 * data yang mengikat kedua pihak** — ia menentukan kapan FG masuk persediaan
 * (§51), jadi subcon tidak menyusunnya sendiri.
 *
 *     view     keduanya — subcon perlu tahu alurnya sendiri
 *     edit     IRC saja — merekalah yang menetapkan standar pemeriksaan
 */
final class AddQualityWorkflowMenu extends Migration
{
    private const MENU_CODE = 'quality_workflows';

    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        // Idempotent: boleh dijalankan ulang tanpa menggandakan menu.
        $existing = $this->db->table('menus')->where('code', self::MENU_CODE)->get()->getFirstRow('array');

        if ($existing === null) {
            $this->db->table('menus')->insert([
                'name'       => 'Alur QC',
                'code'       => self::MENU_CODE,
                'route'      => 'quality_workflows.index',
                'icon'       => 'fas fa-tasks',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $existing['id'];
        }

        $permissionIds = [];

        foreach (['view', 'edit'] as $permission) {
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

    /** @param array<string, int> $permissionIds */
    private function grant(array $permissionIds): void
    {
        $byRoleType = [
            // Subcon melihat alurnya, tetapi tidak menetapkannya: alur QC
            // menentukan kapan FG masuk persediaan (§51), dan itu bukan
            // keputusan pihak yang dinilai olehnya.
            'SUBCON'      => ['view'],
            'PRINCIPAL'   => ['view', 'edit'],
            'SUPER_ADMIN' => ['view', 'edit'],
        ];

        foreach ($byRoleType as $roleType => $permissions) {
            $roles = $this->db->table('roles')
                ->select('id')
                ->where('role_type', $roleType)
                ->get()->getResultArray();

            if ($roles === []) {
                // §149: peran yang tidak ada tidak diarang-arang. Belum ada role
                // ber-`role_type = PRINCIPAL`; sampai pemilik proyek
                // menetapkannya, hanya SUPER_ADMIN yang dapat menyusun alur.
                log_message(
                    'warning',
                    "[Permission] Tidak ada role ber-role_type {$roleType}; hak akses Alur QC "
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
            'DELETE FROM role_permissions WHERE permission_id IN
                 (SELECT id FROM permissions WHERE menu_id = ?)',
            [$menuId],
        );
        $this->db->table('permissions')->where('menu_id', $menuId)->delete();
        $this->db->table('menus')->where('id', $menuId)->delete();
    }
}
