<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SubconUsersSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '3',
                'user_id' => '1',
                'subcon_id' => '1',
                'status' => 'active',
                'created_at' => '2025-08-26 21:15:35.397677',
                'updated_at' => '2025-08-26 21:15:35.397677',
            ],
            [
                'id' => '4',
                'user_id' => '6',
                'subcon_id' => '3',
                'status' => 'active',
                'created_at' => '2025-08-26 21:17:15.428128',
                'updated_at' => '2025-08-26 21:17:15.428128',
            ],
            [
                'id' => '15',
                'user_id' => '24',
                'subcon_id' => '1',
                'status' => 'active',
                'created_at' => '2025-11-22 20:03:07.726347',
                'updated_at' => '2025-11-22 20:03:07.726347',
            ],
            [
                'id' => '16',
                'user_id' => '25',
                'subcon_id' => '1',
                'status' => 'active',
                'created_at' => '2025-11-22 20:05:46.848926',
                'updated_at' => '2025-11-22 20:05:46.848926',
            ],
            [
                'id' => '21',
                'user_id' => '2',
                'subcon_id' => '33',
                'status' => 'active',
                'created_at' => '2026-05-30 11:38:39.841178',
                'updated_at' => '2026-05-30 11:38:39.841178',
            ],
        ];

        $this->db->table('subcon_users')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.subcon_users','id'), COALESCE((SELECT MAX(id) FROM public.subcon_users), 1))");
    }
}
