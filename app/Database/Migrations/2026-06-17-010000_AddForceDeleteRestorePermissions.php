<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddForceDeleteRestorePermissions extends Migration
{
    // menu_id => menu_code (for reference)
    // 3=users, 6=roles, 9=units, 10=subcons, 17=machines, 34=mainproduct, 35=mainbom, 36=mainpricelist
    private array $menuIds = [3, 6, 9, 10, 17, 34, 35, 36];

    public function up()
    {
        // Fresh install (DB kosong) → seeder yang mengisi data; lewati migrasi data ini.
        if ($this->db->table('permissions')->countAllResults() === 0) {
            return;
        }

        $permissions = [];
        $id = 144;

        foreach ($this->menuIds as $menuId) {
            $permissions[] = [
                'id'      => $id++,
                'menu_id' => $menuId,
                'name'    => 'force_delete',
            ];
        }
        foreach ($this->menuIds as $menuId) {
            $permissions[] = [
                'id'      => $id++,
                'menu_id' => $menuId,
                'name'    => 'restore',
            ];
        }

        foreach ($permissions as $perm) {
            $exists = $this->db->table('permissions')
                ->where('menu_id', $perm['menu_id'])
                ->where('name', $perm['name'])
                ->countAllResults();

            if (!$exists) {
                $this->db->table('permissions')->insert($perm);
            }
        }

        // Assign both force_delete and restore to admin (role_id = 1)
        $allNewPerms = $this->db->table('permissions')
            ->whereIn('menu_id', $this->menuIds)
            ->whereIn('name', ['force_delete', 'restore'])
            ->get()
            ->getResultArray();

        foreach ($allNewPerms as $perm) {
            $exists = $this->db->table('role_permissions')
                ->where('role_id', 1)
                ->where('permission_id', $perm['id'])
                ->countAllResults();

            if (!$exists) {
                $this->db->table('role_permissions')->insert([
                    'role_id'       => 1,
                    'permission_id' => $perm['id'],
                ]);
            }
        }

        // Reset permissions sequence
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.permissions','id'), COALESCE((SELECT MAX(id) FROM public.permissions), 1))");
    }

    public function down()
    {
        $perms = $this->db->table('permissions')
            ->whereIn('menu_id', $this->menuIds)
            ->whereIn('name', ['force_delete', 'restore'])
            ->get()
            ->getResultArray();

        $permIds = array_column($perms, 'id');

        if (!empty($permIds)) {
            $this->db->table('role_permissions')->whereIn('permission_id', $permIds)->delete();
            $this->db->table('permissions')->whereIn('id', $permIds)->delete();
        }
    }
}
