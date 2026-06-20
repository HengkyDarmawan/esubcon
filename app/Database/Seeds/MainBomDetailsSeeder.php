<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MainBomDetailsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'main_bom_id' => '1',
                'main_product_id' => '3',
                'name' => 'MT-001',
                'quantity' => '100',
                'unit_id' => '5',
                'price' => null,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-06-18 20:26:35',
                'updated_at' => '2026-06-18 20:26:35',
                'status' => '1',
            ],
            [
                'id' => '2',
                'main_bom_id' => '1',
                'main_product_id' => '4',
                'name' => 'MT-002',
                'quantity' => '250',
                'unit_id' => '5',
                'price' => null,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-06-18 20:26:35',
                'updated_at' => '2026-06-18 20:26:35',
                'status' => '1',
            ],
            [
                'id' => '3',
                'main_bom_id' => '2',
                'main_product_id' => '5',
                'name' => 'MT-003',
                'quantity' => '300',
                'unit_id' => '5',
                'price' => null,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-06-18 20:27:15',
                'updated_at' => '2026-06-18 20:27:15',
                'status' => '1',
            ],
            [
                'id' => '4',
                'main_bom_id' => '2',
                'main_product_id' => '6',
                'name' => 'MT-004',
                'quantity' => '250',
                'unit_id' => '5',
                'price' => null,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-06-18 20:27:15',
                'updated_at' => '2026-06-18 20:27:15',
                'status' => '1',
            ],
            [
                'id' => '5',
                'main_bom_id' => '3',
                'main_product_id' => '8',
                'name' => 'MT-005',
                'quantity' => '200',
                'unit_id' => '5',
                'price' => null,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-06-18 20:42:15',
                'updated_at' => '2026-06-18 20:42:15',
                'status' => '1',
            ],
            [
                'id' => '6',
                'main_bom_id' => '3',
                'main_product_id' => '9',
                'name' => 'MT-006',
                'quantity' => '150',
                'unit_id' => '5',
                'price' => null,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-06-18 20:42:15',
                'updated_at' => '2026-06-18 20:42:15',
                'status' => '1',
            ],
        ];

        $this->db->table('main_bom_details')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.main_bom_details','id'), COALESCE((SELECT MAX(id) FROM public.main_bom_details), 1))");
    }
}
