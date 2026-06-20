<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MenuCategoryDetailsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'menu_category_id' => '3',
                'menu_id' => '1',
                'order' => '1',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '2',
                'menu_category_id' => '3',
                'menu_id' => '2',
                'order' => '2',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '3',
                'menu_category_id' => '3',
                'menu_id' => '38',
                'order' => '3',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '4',
                'menu_category_id' => '3',
                'menu_id' => '30',
                'order' => '4',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '5',
                'menu_category_id' => '3',
                'menu_id' => '39',
                'order' => '5',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '6',
                'menu_category_id' => '3',
                'menu_id' => '31',
                'order' => '6',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '7',
                'menu_category_id' => '3',
                'menu_id' => '16',
                'order' => '7',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '8',
                'menu_category_id' => '3',
                'menu_id' => '29',
                'order' => '8',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '9',
                'menu_category_id' => '3',
                'menu_id' => '32',
                'order' => '9',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '10',
                'menu_category_id' => '2',
                'menu_id' => '34',
                'order' => '1',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '11',
                'menu_category_id' => '2',
                'menu_id' => '35',
                'order' => '2',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '12',
                'menu_category_id' => '2',
                'menu_id' => '36',
                'order' => '3',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '13',
                'menu_category_id' => '2',
                'menu_id' => '10',
                'order' => '4',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '14',
                'menu_category_id' => '2',
                'menu_id' => '9',
                'order' => '5',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '15',
                'menu_category_id' => '2',
                'menu_id' => '17',
                'order' => '6',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '16',
                'menu_category_id' => '2',
                'menu_id' => '40',
                'order' => '7',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '17',
                'menu_category_id' => '4',
                'menu_id' => '3',
                'order' => '1',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '18',
                'menu_category_id' => '4',
                'menu_id' => '6',
                'order' => '2',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '19',
                'menu_category_id' => '4',
                'menu_id' => '8',
                'order' => '3',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '20',
                'menu_category_id' => '4',
                'menu_id' => '14',
                'order' => '4',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => '21',
                'menu_category_id' => '4',
                'menu_id' => '33',
                'order' => '5',
                'created_at' => null,
                'updated_at' => null,
            ],
        ];

        $this->db->table('menu_category_details')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.menu_category_details','id'), COALESCE((SELECT MAX(id) FROM public.menu_category_details), 1))");
    }
}
