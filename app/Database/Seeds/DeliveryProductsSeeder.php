<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DeliveryProductsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'date' => '2026-06-19',
                'transaction_id' => null,
                'code' => 'DLVFG00001',
                'status' => 'confirm',
                'created_at' => '2026-06-19 01:39:39',
                'updated_at' => '2026-06-19 01:46:15',
            ],
        ];

        $this->db->table('delivery_products')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.delivery_products','id'), COALESCE((SELECT MAX(id) FROM public.delivery_products), 1))");
    }
}
