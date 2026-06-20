<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MaterialOrdersSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'order_number' => 'MO-20260618-0001',
                'purchase_order_id' => '1',
                'supplier_name' => '',
                'supplier_contact' => '',
                'order_date' => '2026-06-18',
                'expected_delivery' => null,
                'status' => 'pending',
                'total_amount' => '0.00',
                'notes' => '',
                'created_by' => '2',
                'approved_by' => null,
                'approved_at' => null,
                'created_at' => '2026-06-18 20:30:22',
                'updated_at' => '2026-06-18 20:30:22',
            ],
            [
                'id' => '2',
                'order_number' => 'MO-20260618-0002',
                'purchase_order_id' => '2',
                'supplier_name' => '',
                'supplier_contact' => '',
                'order_date' => '2026-06-18',
                'expected_delivery' => null,
                'status' => 'pending',
                'total_amount' => '0.00',
                'notes' => '',
                'created_by' => '2',
                'approved_by' => null,
                'approved_at' => null,
                'created_at' => '2026-06-18 20:45:39',
                'updated_at' => '2026-06-18 20:45:39',
            ],
            [
                'id' => '3',
                'order_number' => 'MO-20260618-0003',
                'purchase_order_id' => '3',
                'supplier_name' => '',
                'supplier_contact' => '',
                'order_date' => '2026-06-18',
                'expected_delivery' => null,
                'status' => 'pending',
                'total_amount' => '0.00',
                'notes' => '',
                'created_by' => '2',
                'approved_by' => null,
                'approved_at' => null,
                'created_at' => '2026-06-18 21:20:45',
                'updated_at' => '2026-06-18 21:20:45',
            ],
            [
                'id' => '4',
                'order_number' => 'MO-20260618-0004',
                'purchase_order_id' => '4',
                'supplier_name' => '',
                'supplier_contact' => '',
                'order_date' => '2026-06-18',
                'expected_delivery' => null,
                'status' => 'pending',
                'total_amount' => '0.00',
                'notes' => '',
                'created_by' => '2',
                'approved_by' => null,
                'approved_at' => null,
                'created_at' => '2026-06-18 23:14:35',
                'updated_at' => '2026-06-18 23:14:35',
            ],
            [
                'id' => '5',
                'order_number' => 'MO-20260619-0001',
                'purchase_order_id' => '5',
                'supplier_name' => '',
                'supplier_contact' => '',
                'order_date' => '2026-06-19',
                'expected_delivery' => null,
                'status' => 'pending',
                'total_amount' => '0.00',
                'notes' => '',
                'created_by' => '2',
                'approved_by' => null,
                'approved_at' => null,
                'created_at' => '2026-06-19 17:45:26',
                'updated_at' => '2026-06-19 17:45:26',
            ],
        ];

        $this->db->table('material_orders')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.material_orders','id'), COALESCE((SELECT MAX(id) FROM public.material_orders), 1))");
    }
}
