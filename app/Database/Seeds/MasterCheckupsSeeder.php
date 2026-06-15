<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MasterCheckupsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'name' => 'orang',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '2',
                'name' => 'alat',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '3',
                'name' => 'bahan',
                'created_at' => null,
                'updated_at' => null,
            ],
        ];

        $this->db->table('master_checkups')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.master_checkups','id'), COALESCE((SELECT MAX(id) FROM public.master_checkups), 1))");
    }
}
