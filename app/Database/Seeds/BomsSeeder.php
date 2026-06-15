<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BomsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '12',
                'product_id' => '14',
                'material_id' => '16',
                'material_quantity' => '0.20',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '13',
                'product_id' => '14',
                'material_id' => '17',
                'material_quantity' => '0.35',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '15',
                'product_id' => '14',
                'material_id' => '18',
                'material_quantity' => '0.35',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '16',
                'product_id' => '3',
                'material_id' => '18',
                'material_quantity' => '1.00',
                'created_at' => '2025-11-08 21:50:18',
                'updated_at' => '2025-11-08 21:50:18',
            ],
            [
                'id' => '24',
                'product_id' => '3',
                'material_id' => '17',
                'material_quantity' => '1.00',
                'created_at' => '2025-11-08 21:55:02',
                'updated_at' => '2025-11-08 21:55:02',
            ],
            [
                'id' => '25',
                'product_id' => '10',
                'material_id' => '8',
                'material_quantity' => '1.00',
                'created_at' => '2025-11-10 16:18:05',
                'updated_at' => '2025-11-10 16:18:05',
            ],
            [
                'id' => '26',
                'product_id' => '10',
                'material_id' => '7',
                'material_quantity' => '1.00',
                'created_at' => '2025-11-10 16:24:23',
                'updated_at' => '2025-11-10 16:24:23',
            ],
            [
                'id' => '27',
                'product_id' => '15',
                'material_id' => '9',
                'material_quantity' => '1.00',
                'created_at' => '2025-11-13 12:47:50',
                'updated_at' => '2025-11-13 12:47:50',
            ],
            [
                'id' => '28',
                'product_id' => '18',
                'material_id' => '6',
                'material_quantity' => '1.00',
                'created_at' => '2025-12-19 15:42:11',
                'updated_at' => '2025-12-19 15:42:11',
            ],
        ];

        $this->db->table('boms')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.boms','id'), COALESCE((SELECT MAX(id) FROM public.boms), 1))");
    }
}
