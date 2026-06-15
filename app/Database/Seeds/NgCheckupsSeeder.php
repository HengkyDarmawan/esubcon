<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class NgCheckupsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '3',
                'checkup_id' => '32',
                'master_checkup_id' => '1',
                'note' => 'orangnya1',
                'created_at' => '2026-05-21 11:37:50',
                'updated_at' => '2026-05-21 11:37:50',
            ],
            [
                'id' => '4',
                'checkup_id' => '32',
                'master_checkup_id' => '2',
                'note' => 'alatnya1',
                'created_at' => '2026-05-21 11:37:50',
                'updated_at' => '2026-05-21 11:37:50',
            ],
            [
                'id' => '5',
                'checkup_id' => '33',
                'master_checkup_id' => '3',
                'note' => '2',
                'created_at' => '2026-05-21 11:39:00',
                'updated_at' => '2026-05-21 11:39:00',
            ],
            [
                'id' => '6',
                'checkup_id' => '33',
                'master_checkup_id' => '1',
                'note' => '2',
                'created_at' => '2026-05-21 11:39:00',
                'updated_at' => '2026-05-21 11:39:00',
            ],
            [
                'id' => '7',
                'checkup_id' => '40',
                'master_checkup_id' => '2',
                'note' => '2',
                'created_at' => '2026-05-21 11:43:37',
                'updated_at' => '2026-05-21 11:43:37',
            ],
            [
                'id' => '8',
                'checkup_id' => '40',
                'master_checkup_id' => '3',
                'note' => '2',
                'created_at' => '2026-05-21 11:43:37',
                'updated_at' => '2026-05-21 11:43:37',
            ],
        ];

        $this->db->table('ng_checkups')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.ng_checkups','id'), COALESCE((SELECT MAX(id) FROM public.ng_checkups), 1))");
    }
}
