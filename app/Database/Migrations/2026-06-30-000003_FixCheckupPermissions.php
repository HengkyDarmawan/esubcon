<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class FixCheckupPermissions extends Migration
{
    public function up()
    {
        // Pemasangan baru: `menus` masih kosong, jadi menu_id 29 belum ada dan
        // insert di bawah akan melanggar `permissions_menu_id_foreign`. Migration
        // data lain di repo ini memakai penjaga yang sama, mis.
        // 2026-06-17-020000_HideMenusAndReorganizeSidebar.php:15.
        if ($this->db->table('menus')->where('id', 29)->countAllResults() === 0) {
            return;
        }

        // Add process2 permission for checkups (menu_id=29) — for admin_checkup2 (status 1→2)
        $this->db->table('permissions')->insert([
            'menu_id'    => 29,
            'name'       => 'process2',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $process2Id = $this->db->insertID();

        // Get role IDs
        $checkup2Role = $this->db->table('roles')->where('name', 'admin_checkup2')->get()->getRow();
        $checkup3Role = $this->db->table('roles')->where('name', 'admin_checkup3')->get()->getRow();
        $penjahitRole = $this->db->table('roles')->where('name', 'penjahit')->get()->getRow();

        // Get existing process permission for checkups
        $processPermission = $this->db->table('permissions')
            ->where('menu_id', 29)
            ->where('name', 'process')
            ->get()->getRow();

        if ($checkup2Role && $processPermission) {
            // Remove checkups.process from admin_checkup2 (they get process2 instead)
            $this->db->table('role_permissions')
                ->where('role_id', $checkup2Role->id)
                ->where('permission_id', $processPermission->id)
                ->delete();

            // Grant checkups.process2 to admin_checkup2
            $this->db->table('role_permissions')->insert([
                'role_id'       => $checkup2Role->id,
                'permission_id' => $process2Id,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }

        if ($penjahitRole && $processPermission) {
            // Remove checkups.process from penjahit
            $this->db->table('role_permissions')
                ->where('role_id', $penjahitRole->id)
                ->where('permission_id', $processPermission->id)
                ->delete();
        }
    }

    public function down()
    {
        $process2Permission = $this->db->table('permissions')
            ->where('menu_id', 29)
            ->where('name', 'process2')
            ->get()->getRow();

        $processPermission = $this->db->table('permissions')
            ->where('menu_id', 29)
            ->where('name', 'process')
            ->get()->getRow();

        $checkup2Role = $this->db->table('roles')->where('name', 'admin_checkup2')->get()->getRow();
        $penjahitRole = $this->db->table('roles')->where('name', 'penjahit')->get()->getRow();

        if ($process2Permission && $checkup2Role) {
            $this->db->table('role_permissions')
                ->where('role_id', $checkup2Role->id)
                ->where('permission_id', $process2Permission->id)
                ->delete();
        }

        if ($processPermission && $checkup2Role) {
            $this->db->table('role_permissions')->insert([
                'role_id'       => $checkup2Role->id,
                'permission_id' => $processPermission->id,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }

        if ($processPermission && $penjahitRole) {
            $this->db->table('role_permissions')->insert([
                'role_id'       => $penjahitRole->id,
                'permission_id' => $processPermission->id,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }

        if ($process2Permission) {
            $this->db->table('role_permissions')->where('permission_id', $process2Permission->id)->delete();
            $this->db->table('permissions')->where('id', $process2Permission->id)->delete();
        }
    }
}
