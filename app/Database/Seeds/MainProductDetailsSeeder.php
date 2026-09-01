<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MainProductDetailsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'main_product_id' => '1',
                'subcon_id' => '37',
                'quantity' => '20',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:11:26',
                'updated_at' => '2026-06-19 01:39:39',
                'qty_temporary' => '0',
            ],
            [
                'id' => '2',
                'main_product_id' => '2',
                'subcon_id' => '37',
                'quantity' => '50',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:12:54',
                'updated_at' => '2026-06-19 01:39:39',
                'qty_temporary' => '0',
            ],
            [
                'id' => '3',
                'main_product_id' => '3',
                'subcon_id' => '37',
                'quantity' => '380000',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:13:05',
                'updated_at' => '2026-06-18 23:53:04',
                'qty_temporary' => '0',
            ],
            [
                'id' => '4',
                'main_product_id' => '4',
                'subcon_id' => '37',
                'quantity' => '950000',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:13:14',
                'updated_at' => '2026-06-18 23:53:04',
                'qty_temporary' => '0',
            ],
            [
                'id' => '5',
                'main_product_id' => '5',
                'subcon_id' => '37',
                'quantity' => '1735',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:13:25',
                'updated_at' => '2026-06-19 17:51:12',
                'qty_temporary' => '0',
            ],
            [
                'id' => '6',
                'main_product_id' => '6',
                'subcon_id' => '37',
                'quantity' => '1375',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:13:40',
                'updated_at' => '2026-06-19 00:01:18',
                'qty_temporary' => '0',
            ],
            [
                'id' => '7',
                'main_product_id' => '7',
                'subcon_id' => '37',
                'quantity' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:38:48',
                'updated_at' => '2026-06-19 01:39:39',
                'qty_temporary' => '0',
            ],
            [
                'id' => '8',
                'main_product_id' => '9',
                'subcon_id' => '37',
                'quantity' => '284.25',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:39:28',
                'updated_at' => '2026-06-18 23:37:14',
                'qty_temporary' => '0',
            ],
            [
                'id' => '9',
                'main_product_id' => '8',
                'subcon_id' => '37',
                'quantity' => '379',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:39:41',
                'updated_at' => '2026-06-18 23:37:14',
                'qty_temporary' => '0',
            ],
            [
                'id' => '11',
                'main_product_id' => '1',
                'subcon_id' => '1',
                'quantity' => '160',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-06-19 01:46:15',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_temporary' => '0',
            ],
            [
                'id' => '12',
                'main_product_id' => '2',
                'subcon_id' => '1',
                'quantity' => '430',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-06-19 01:46:15',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_temporary' => '0',
            ],
            [
                'id' => '13',
                'main_product_id' => '7',
                'subcon_id' => '1',
                'quantity' => '100',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-06-19 01:46:15',
                'updated_at' => '2026-06-19 01:46:15',
                'qty_temporary' => '0',
            ],
        ];

        $this->db->table('main_product_details')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.main_product_details','id'), COALESCE((SELECT MAX(id) FROM public.main_product_details), 1))");
    }
}
