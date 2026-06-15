<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MainPricelistsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'number' => 'PL20260120001',
                'subcon_id' => '2',
                'start_date' => '2026-01-20',
                'end_date' => '2026-01-22',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-01-20 10:36:17',
                'updated_at' => '2026-06-15 00:18:24',
                'main_product_id' => null,
            ],
            [
                'id' => '2',
                'number' => 'PL20260120002',
                'subcon_id' => '2',
                'start_date' => '2026-01-01',
                'end_date' => '2026-01-20',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-01-20 14:54:23',
                'updated_at' => '2026-06-15 00:18:24',
                'main_product_id' => null,
            ],
            [
                'id' => '3',
                'number' => 'PL20260120003',
                'subcon_id' => '2',
                'start_date' => '2026-01-20',
                'end_date' => '2026-01-30',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-01-20 14:54:23',
                'updated_at' => '2026-01-21 10:56:18',
                'main_product_id' => null,
            ],
            [
                'id' => '4',
                'number' => 'PL20260131001',
                'subcon_id' => '2',
                'start_date' => '2026-03-01',
                'end_date' => '2026-03-31',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-01-31 23:25:39',
                'updated_at' => '2026-06-15 00:18:24',
                'main_product_id' => null,
            ],
            [
                'id' => '5',
                'number' => 'PL20260507001',
                'subcon_id' => '1',
                'start_date' => '2026-05-07',
                'end_date' => '2026-05-30',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-05-07 13:54:58',
                'updated_at' => '2026-06-15 00:18:24',
                'main_product_id' => null,
            ],
            [
                'id' => '6',
                'number' => 'PL20260507002',
                'subcon_id' => '31',
                'start_date' => '2026-05-07',
                'end_date' => '2026-06-30',
                'status' => '1',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-05-07 14:05:39',
                'updated_at' => '2026-06-03 22:29:58',
                'main_product_id' => null,
            ],
            [
                'id' => '7',
                'number' => 'PL20260507003',
                'subcon_id' => '32',
                'start_date' => '2026-05-07',
                'end_date' => '2026-05-30',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-05-07 14:06:08',
                'updated_at' => '2026-06-15 00:18:24',
                'main_product_id' => null,
            ],
            [
                'id' => '8',
                'number' => 'PL20260514001',
                'subcon_id' => '33',
                'start_date' => '2026-05-14',
                'end_date' => '2026-06-30',
                'status' => '1',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-05-14 13:34:00',
                'updated_at' => '2026-06-03 22:32:03',
                'main_product_id' => null,
            ],
            [
                'id' => '9',
                'number' => 'PL20260514002',
                'subcon_id' => '34',
                'start_date' => '2026-05-14',
                'end_date' => '2026-06-30',
                'status' => '1',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2026-05-14 13:34:29',
                'updated_at' => '2026-06-03 22:31:54',
                'main_product_id' => null,
            ],
        ];

        $this->db->table('main_pricelists')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.main_pricelists','id'), COALESCE((SELECT MAX(id) FROM public.main_pricelists), 1))");
    }
}
