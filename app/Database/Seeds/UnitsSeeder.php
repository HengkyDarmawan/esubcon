<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UnitsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'name' => 'cm',
                'created_at' => null,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '2',
                'name' => 'mm',
                'created_at' => null,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '3',
                'name' => 'kg',
                'created_at' => null,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '4',
                'name' => 'pcs',
                'created_at' => null,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '5',
                'name' => 'gram',
                'created_at' => null,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '7',
                'name' => 'km',
                'created_at' => null,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '8',
                'name' => 'lusin',
                'created_at' => null,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '9',
                'name' => 'Karung',
                'created_at' => '2025-10-31 21:05:01',
                'updated_at' => '2025-10-31 21:05:01',
                'deleted_at' => null,
            ],
            [
                'id' => '10',
                'name' => 'tes',
                'created_at' => '2025-11-16 21:39:47',
                'updated_at' => '2025-11-16 21:39:47',
                'deleted_at' => null,
            ],
        ];

        $this->db->table('units')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.units','id'), COALESCE((SELECT MAX(id) FROM public.units), 1))");
    }
}
