<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MainBomsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'main_product_id' => '1',
                'code' => '20260618001',
                'date' => '2026-06-17',
                'subcon_id' => '37',
                'price' => '0',
                'note' => '',
                'expired_date' => '2026-06-30',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:26:35',
                'updated_at' => '2026-06-18 20:26:35',
                'status' => '1',
            ],
            [
                'id' => '2',
                'main_product_id' => '2',
                'code' => '20260618002',
                'date' => '2026-06-17',
                'subcon_id' => '37',
                'price' => '0',
                'note' => '',
                'expired_date' => '2026-06-30',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:27:15',
                'updated_at' => '2026-06-18 20:27:15',
                'status' => '1',
            ],
            [
                'id' => '3',
                'main_product_id' => '7',
                'code' => '20260618003',
                'date' => '2026-06-17',
                'subcon_id' => '37',
                'price' => '0',
                'note' => '',
                'expired_date' => '2026-06-30',
                'created_by' => '1',
                'updated_by' => null,
                'created_at' => '2026-06-18 20:42:15',
                'updated_at' => '2026-06-18 20:42:15',
                'status' => '1',
            ],
        ];

        $this->db->table('main_boms')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.main_boms','id'), COALESCE((SELECT MAX(id) FROM public.main_boms), 1))");
    }
}
