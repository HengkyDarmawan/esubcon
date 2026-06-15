<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ServicesSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'name' => 'Jahit XXL',
                'created_at' => null,
                'updated_at' => null,
                'subcon_id' => '1',
                'created_by' => null,
                'updated_by' => null,
                'code' => null,
            ],
            [
                'id' => '2',
                'name' => '211',
                'created_at' => null,
                'updated_at' => null,
                'subcon_id' => '1',
                'created_by' => null,
                'updated_by' => null,
                'code' => null,
            ],
            [
                'id' => '3',
                'name' => '22',
                'created_at' => null,
                'updated_at' => null,
                'subcon_id' => '2',
                'created_by' => null,
                'updated_by' => null,
                'code' => null,
            ],
            [
                'id' => '4',
                'name' => 'jasa bikin indomie',
                'created_at' => '2025-11-08 21:06:15',
                'updated_at' => '2025-11-08 21:06:15',
                'subcon_id' => '2',
                'created_by' => null,
                'updated_by' => null,
                'code' => 'S-indomie',
            ],
            [
                'id' => '5',
                'name' => 'tes1',
                'created_at' => '2025-12-23 15:20:26',
                'updated_at' => '2025-12-23 15:20:26',
                'subcon_id' => '2',
                'created_by' => null,
                'updated_by' => null,
                'code' => 's-tes1',
            ],
            [
                'id' => '6',
                'name' => 'tes2',
                'created_at' => '2025-12-23 15:20:36',
                'updated_at' => '2025-12-23 15:20:36',
                'subcon_id' => '2',
                'created_by' => null,
                'updated_by' => null,
                'code' => 's-tes2',
            ],
        ];

        $this->db->table('services')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.services','id'), COALESCE((SELECT MAX(id) FROM public.services), 1))");
    }
}
