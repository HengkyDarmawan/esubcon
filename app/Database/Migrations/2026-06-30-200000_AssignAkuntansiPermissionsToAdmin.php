<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AssignAkuntansiPermissionsToAdmin extends Migration
{
    public function up(): void
    {
        // Cari role dari user admin@gmail.com
        $user = $this->db->table('users')
            ->where('email', 'admin@gmail.com')
            ->where('deleted_at IS NULL')
            ->get()->getRowArray();

        if (! $user) {
            return;
        }

        $roleId = (int) $user['role_id'];

        // Ambil semua permission dari menu akuntansi
        $menuCodes = ['jurnal_umum', 'buku_besar', 'jurnal_penutup'];
        $menus     = $this->db->table('menus')
            ->whereIn('code', $menuCodes)
            ->get()->getResultArray();

        if (empty($menus)) {
            return;
        }

        $menuIds = array_column($menus, 'id');

        $perms = $this->db->table('permissions')
            ->whereIn('menu_id', $menuIds)
            ->get()->getResultArray();

        foreach ($perms as $perm) {
            $exists = $this->db->table('role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $perm['id'])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('role_permissions')->insert([
                    'role_id'       => $roleId,
                    'permission_id' => $perm['id'],
                ]);
            }
        }
    }

    public function down(): void
    {
        $user = $this->db->table('users')
            ->where('email', 'admin@gmail.com')
            ->get()->getRowArray();

        if (! $user) {
            return;
        }

        $roleId = (int) $user['role_id'];

        $menuCodes = ['jurnal_umum', 'buku_besar', 'jurnal_penutup'];
        $menus     = $this->db->table('menus')
            ->whereIn('code', $menuCodes)
            ->get()->getResultArray();

        if (empty($menus)) {
            return;
        }

        $menuIds = array_column($menus, 'id');

        $perms = $this->db->table('permissions')
            ->whereIn('menu_id', $menuIds)
            ->get()->getResultArray();

        foreach ($perms as $perm) {
            $this->db->table('role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $perm['id'])
                ->delete();
        }
    }
}
