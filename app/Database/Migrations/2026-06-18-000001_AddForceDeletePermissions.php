<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddForceDeletePermissions extends Migration
{
    public function up(): void
    {
        // Fresh install (DB kosong) → seeder yang mengisi data; lewati migrasi data ini.
        if ($this->db->table('permissions')->countAllResults() === 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        // menu_id 2  = transactions, menu_id 38 = transaction_material
        $rows = [
            ['menu_id' => 2,  'name' => 'force_delete', 'created_at' => $now, 'updated_at' => $now],
            ['menu_id' => 38, 'name' => 'force_delete', 'created_at' => $now, 'updated_at' => $now],
        ];

        foreach ($rows as $row) {
            $exists = $this->db->table('permissions')
                ->where('menu_id', $row['menu_id'])
                ->where('name', $row['name'])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('permissions')->insert($row);
            }
        }
    }

    public function down(): void
    {
        $this->db->table('permissions')
            ->whereIn('menu_id', [2, 38])
            ->where('name', 'force_delete')
            ->delete();
    }
}
