<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DeliveryProductDetailsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'delivery_product_id' => '1',
                'product_id' => '1',
                'qty' => '100.00',
                'created_at' => '2026-06-19 01:39:39',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_received' => '100.00',
                'price' => '0',
                'price_service' => '0',
                'transaction_id' => '1',
            ],
            [
                'id' => '2',
                'delivery_product_id' => '1',
                'product_id' => '2',
                'qty' => '80.00',
                'created_at' => '2026-06-19 01:39:39',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_received' => '80.00',
                'price' => '0',
                'price_service' => '0',
                'transaction_id' => '1',
            ],
            [
                'id' => '3',
                'delivery_product_id' => '1',
                'product_id' => '7',
                'qty' => '100.00',
                'created_at' => '2026-06-19 01:39:39',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_received' => '100.00',
                'price' => '0',
                'price_service' => '0',
                'transaction_id' => '2',
            ],
            [
                'id' => '4',
                'delivery_product_id' => '1',
                'product_id' => '1',
                'qty' => '40.00',
                'created_at' => '2026-06-19 01:39:39',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_received' => '40.00',
                'price' => '0',
                'price_service' => '0',
                'transaction_id' => '3',
            ],
            [
                'id' => '5',
                'delivery_product_id' => '1',
                'product_id' => '2',
                'qty' => '200.00',
                'created_at' => '2026-06-19 01:39:39',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_received' => '200.00',
                'price' => '0',
                'price_service' => '0',
                'transaction_id' => '3',
            ],
            [
                'id' => '6',
                'delivery_product_id' => '1',
                'product_id' => '1',
                'qty' => '20.00',
                'created_at' => '2026-06-19 01:39:39',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_received' => '20.00',
                'price' => '0',
                'price_service' => '0',
                'transaction_id' => '4',
            ],
            [
                'id' => '7',
                'delivery_product_id' => '1',
                'product_id' => '2',
                'qty' => '150.00',
                'created_at' => '2026-06-19 01:39:39',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_received' => '150.00',
                'price' => '0',
                'price_service' => '0',
                'transaction_id' => '4',
            ],
        ];

        $this->db->table('delivery_product_details')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.delivery_product_details','id'), COALESCE((SELECT MAX(id) FROM public.delivery_product_details), 1))");
    }
}
