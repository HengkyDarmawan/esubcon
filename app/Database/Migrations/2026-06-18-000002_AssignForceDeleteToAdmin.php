<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AssignForceDeleteToAdmin extends Migration
{
    public function up(): void
    {
        // Fresh install (DB kosong) → seeder yang mengisi data; lewati migrasi data ini.
        if ($this->db->table('permissions')->countAllResults() === 0) {
            return;
        }

        // Ambil permission id untuk force_delete di menu transactions (menu_id=2) dan transaction_material (menu_id=38)
        $permissions = $this->db->table('permissions')
            ->whereIn('menu_id', [2, 38])
            ->where('name', 'force_delete')
            ->get()
            ->getResultArray();

        foreach ($permissions as $perm) {
            $exists = $this->db->table('role_permissions')
                ->where('role_id', 1)
                ->where('permission_id', $perm['id'])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('role_permissions')->insert([
                    'role_id'       => 1,
                    'permission_id' => $perm['id'],
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissions = $this->db->table('permissions')
            ->whereIn('menu_id', [2, 38])
            ->where('name', 'force_delete')
            ->get()
            ->getResultArray();

        foreach ($permissions as $perm) {
            $this->db->table('role_permissions')
                ->where('role_id', 1)
                ->where('permission_id', $perm['id'])
                ->delete();
        }
    }
}
