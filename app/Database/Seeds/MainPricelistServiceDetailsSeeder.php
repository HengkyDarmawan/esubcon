<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MainPricelistServiceDetailsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'main_pricelist_id' => '1',
                'main_product_id' => '16',
                'cutting' => '1',
                'packing' => '2',
                'finishing' => '3',
                'checking' => '4',
                'status' => '0',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-02-10 12:19:52',
                'updated_at' => '2026-06-15 00:18:24',
            ],
            [
                'id' => '2',
                'main_pricelist_id' => '1',
                'main_product_id' => '5',
                'cutting' => '3',
                'packing' => '3',
                'finishing' => '3',
                'checking' => '3',
                'status' => '0',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-02-10 12:19:52',
                'updated_at' => '2026-06-15 00:18:24',
            ],
            [
                'id' => '16',
                'main_pricelist_id' => '2',
                'main_product_id' => '15',
                'cutting' => '1',
                'packing' => '1',
                'finishing' => '1',
                'checking' => '11',
                'status' => '0',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-05-07 11:46:06',
                'updated_at' => '2026-06-15 00:18:24',
            ],
            [
                'id' => '17',
                'main_pricelist_id' => '2',
                'main_product_id' => '15',
                'cutting' => '1',
                'packing' => '1',
                'finishing' => '1',
                'checking' => '1',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-05-07 11:49:15',
                'updated_at' => '2026-06-15 00:18:24',
            ],
            [
                'id' => '18',
                'main_pricelist_id' => '3',
                'main_product_id' => '15',
                'cutting' => '1000',
                'packing' => '1500',
                'finishing' => '2400',
                'checking' => '5500',
                'status' => '0',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-05-07 13:51:45',
                'updated_at' => '2026-06-15 00:18:24',
            ],
            [
                'id' => '19',
                'main_pricelist_id' => '4',
                'main_product_id' => '15',
                'cutting' => '1500',
                'packing' => '2000',
                'finishing' => '3500',
                'checking' => '4000',
                'status' => '0',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => '2026-05-07 13:53:46',
                'updated_at' => '2026-06-15 00:18:24',
            ],
        ];

        $this->db->table('main_pricelist_service_details')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.main_pricelist_service_details','id'), COALESCE((SELECT MAX(id) FROM public.main_pricelist_service_details), 1))");
    }
}
