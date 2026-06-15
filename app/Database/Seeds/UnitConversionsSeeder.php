<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UnitConversionsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '2',
                'unit_id' => '4',
                'unit_id2' => '8',
                'ratio' => '12.0000',
                'ratio2' => '1.0000',
            ],
            [
                'id' => '3',
                'unit_id' => '3',
                'unit_id2' => '5',
                'ratio' => '1.0000',
                'ratio2' => '1000.0000',
            ],
            [
                'id' => '4',
                'unit_id' => '9',
                'unit_id2' => '3',
                'ratio' => '1.0000',
                'ratio2' => '25.0000',
            ],
        ];

        $this->db->table('unit_conversions')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.unit_conversions','id'), COALESCE((SELECT MAX(id) FROM public.unit_conversions), 1))");
    }
}
