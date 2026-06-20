<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCheckupCreatePermissionToPenjahit extends Migration
{
    public function up()
    {
        // Fresh install (DB kosong) → seeder yang mengisi data; lewati migrasi data ini.
        if ($this->db->table('permissions')->countAllResults() === 0) {
            return;
        }

        $exists = $this->db->table('role_permissions')
            ->where('role_id', 2)
            ->where('permission_id', 97)
            ->countAllResults();

        if (!$exists) {
            $this->db->table('role_permissions')->insert([
                'role_id'       => 2,
                'permission_id' => 97,
            ]);
        }
    }

    public function down()
    {
        $this->db->table('role_permissions')
            ->where('role_id', 2)
            ->where('permission_id', 97)
            ->delete();
    }
}
