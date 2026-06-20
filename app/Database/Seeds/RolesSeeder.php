<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'name' => 'admin',
                'created_at' => '2025-08-13 19:29:06',
                'updated_at' => '2025-08-13 19:29:06',
                'deleted_at' => null,
            ],
            [
                'id' => '2',
                'name' => 'penjahit',
                'created_at' => '2025-08-13 19:29:06',
                'updated_at' => '2025-08-13 19:29:06',
                'deleted_at' => null,
            ],
            [
                'id' => '13',
                'name' => 'admin_checkup2',
                'created_at' => '2025-11-01 09:43:46',
                'updated_at' => '2025-11-01 09:43:46',
                'deleted_at' => null,
            ],
            [
                'id' => '14',
                'name' => 'admin_checkup3',
                'created_at' => '2025-11-01 09:43:51',
                'updated_at' => '2025-11-01 09:43:51',
                'deleted_at' => null,
            ],
        ];

        $this->db->table('roles')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.roles','id'), COALESCE((SELECT MAX(id) FROM public.roles), 1))");
    }
}
