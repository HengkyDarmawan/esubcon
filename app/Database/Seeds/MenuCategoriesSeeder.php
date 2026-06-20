<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MenuCategoriesSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '2',
                'name' => 'Master Data',
                'order' => '2',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '3',
                'name' => 'Transaksi',
                'order' => '1',
                'created_at' => null,
                'updated_at' => '2025-10-11 21:36:11',
            ],
            [
                'id' => '4',
                'name' => 'Pengaturan',
                'order' => '3',
                'created_at' => null,
                'updated_at' => null,
            ],
        ];

        $this->db->table('menu_categories')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.menu_categories','id'), COALESCE((SELECT MAX(id) FROM public.menu_categories), 1))");
    }
}
