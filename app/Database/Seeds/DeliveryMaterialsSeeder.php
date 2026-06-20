<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DeliveryMaterialsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'date' => '2026-06-18',
                'transaction_id' => '1',
                'code' => 'DLVMT000001',
                'status' => 'pending',
                'created_at' => '2026-06-18 22:11:47',
                'updated_at' => '2026-06-18 22:11:47',
            ],
            [
                'id' => '2',
                'date' => '2026-06-18',
                'transaction_id' => '2',
                'code' => 'DLVMT000002',
                'status' => 'pending',
                'created_at' => '2026-06-18 22:17:23',
                'updated_at' => '2026-06-18 22:17:23',
            ],
            [
                'id' => '3',
                'date' => '2026-06-18',
                'transaction_id' => '2',
                'code' => 'DLVMT000003',
                'status' => 'confirm',
                'created_at' => '2026-06-18 22:18:14',
                'updated_at' => '2026-06-18 22:18:49',
            ],
            [
                'id' => '4',
                'date' => '2026-06-18',
                'transaction_id' => null,
                'code' => 'DLVMT000004',
                'status' => 'confirm',
                'created_at' => '2026-06-18 23:17:50',
                'updated_at' => '2026-06-18 23:18:35',
            ],
            [
                'id' => '5',
                'date' => '2026-06-19',
                'transaction_id' => '5',
                'code' => 'DLVMT000005',
                'status' => 'pending',
                'created_at' => '2026-06-19 17:48:43',
                'updated_at' => '2026-06-19 17:48:43',
            ],
            [
                'id' => '6',
                'date' => '2026-06-19',
                'transaction_id' => '5',
                'code' => 'DLVMT000006',
                'status' => 'confirm',
                'created_at' => '2026-06-19 17:50:10',
                'updated_at' => '2026-06-19 17:51:12',
            ],
        ];

        $this->db->table('delivery_materials')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.delivery_materials','id'), COALESCE((SELECT MAX(id) FROM public.delivery_materials), 1))");
    }
}
