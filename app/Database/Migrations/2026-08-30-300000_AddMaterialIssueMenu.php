<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menu dan hak akses untuk Pengeluaran Material
 * (AUDIT_AND_REFACTOR.md §42, §43, §117, §141).
 *
 * Port 14 membangun `MaterialIssueService` lengkap dengan penjagaannya, tetapi
 * satu-satunya pemanggilnya adalah pemotongan otomatis dari BOM di
 * `Checkup::create()`. Akibatnya `issued_qty` selalu sama dengan usulan, dan
 * §42 belum berlaku: konsumsi tercatat sebagai RENCANA, bukan kejadian.
 * `returnMaterial()` bahkan tidak pernah dipanggil sama sekali, sehingga §43
 * belum punya jalan masuk.
 *
 * Pembagian haknya mengikuti §42 dan §141: yang mengeluarkan material adalah
 * pihak yang mengerjakannya, dan merekalah yang tahu berapa yang benar-benar
 * keluar.
 *
 *     view     keduanya — IRC perlu melihat pemakaian bahannya (§44)
 *     create   SUBCON   — merekalah yang mengeluarkan dan mengembalikan
 */
final class AddMaterialIssueMenu extends Migration
{
    private const MENU_CODE = 'material_issues';

    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        // Idempotent: boleh dijalankan ulang tanpa menggandakan menu.
        $existing = $this->db->table('menus')->where('code', self::MENU_CODE)->get()->getFirstRow('array');

        if ($existing === null) {
            $this->db->table('menus')->insert([
                'name'       => 'Pengeluaran Material',
                'code'       => self::MENU_CODE,
                'route'      => 'material_issues.index',
                'icon'       => 'fas fa-dolly',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $existing['id'];
        }

        $permissionIds = [];

        foreach (['view', 'create'] as $permission) {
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
            // §42: yang mengeluarkan material adalah pihak yang mengerjakannya,
            // dan merekalah yang tahu berapa yang benar-benar keluar.
            'SUBCON'      => ['view', 'create'],
            // §44: IRC membaca pemakaian bahannya, tetapi tidak mencatatkannya.
            'PRINCIPAL'   => ['view'],
            'SUPER_ADMIN' => ['view', 'create'],
        ];

        foreach ($byRoleType as $roleType => $permissions) {
            $roles = $this->db->table('roles')
                ->select('id')
                ->where('role_type', $roleType)
                ->get()->getResultArray();

            if ($roles === []) {
                // §149: peran yang tidak ada tidak diarang-arang. Belum ada role
                // ber-`role_type = PRINCIPAL`; itu keputusan pemilik proyek.
                log_message(
                    'warning',
                    "[Permission] Tidak ada role ber-role_type {$roleType}; hak akses Pengeluaran Material "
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
