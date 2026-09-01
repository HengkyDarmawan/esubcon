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
                'number' => 'PL20260618001',
                'subcon_id' => '37',
                'start_date' => '2026-06-17',
                'end_date' => '2026-06-30',
                'status' => '1',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:25:44',
                'updated_at' => '2026-06-18 20:40:45',
                'main_product_id' => null,
            ],
        ];

        $this->db->table('main_pricelists')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.main_pricelists','id'), COALESCE((SELECT MAX(id) FROM public.main_pricelists), 1))");
    }
}
