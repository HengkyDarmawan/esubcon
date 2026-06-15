<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MainPricelistServicesSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'number' => 'PL20260210001',
                'subcon_id' => '2',
                'start_date' => '2026-02-10',
                'end_date' => '2026-02-28',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-02-10 12:19:52',
                'updated_at' => '2026-06-15 00:18:24',
            ],
            [
                'id' => '2',
                'number' => 'PL20260507001',
                'subcon_id' => '3',
                'start_date' => '2026-05-07',
                'end_date' => '2026-05-30',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-05-07 11:46:06',
                'updated_at' => '2026-06-15 00:18:24',
            ],
            [
                'id' => '3',
                'number' => 'PL20260507002',
                'subcon_id' => '1',
                'start_date' => '2026-05-07',
                'end_date' => '2026-05-30',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-05-07 13:51:45',
                'updated_at' => '2026-06-15 00:18:24',
            ],
            [
                'id' => '4',
                'number' => 'PL20260507003',
                'subcon_id' => '1',
                'start_date' => '2026-05-07',
                'end_date' => '2026-05-30',
                'status' => '0',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-05-07 13:53:46',
                'updated_at' => '2026-06-15 00:18:24',
            ],
        ];

        $this->db->table('main_pricelist_services')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.main_pricelist_services','id'), COALESCE((SELECT MAX(id) FROM public.main_pricelist_services), 1))");
    }
}
