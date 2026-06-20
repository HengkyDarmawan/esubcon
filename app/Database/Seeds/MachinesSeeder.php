<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MachinesSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'code' => 'M-1',
                'name' => 'Machine 1',
                'notes' => '-
',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2025-10-11 21:45:05',
                'updated_at' => '2025-10-11 21:45:05',
                'capacity' => '10',
                'deleted_at' => null,
            ],
            [
                'id' => '2',
                'code' => 'M-2',
                'name' => 'Machine 2',
                'notes' => '-',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2025-10-11 21:45:13',
                'updated_at' => '2025-10-11 21:45:13',
                'capacity' => '20',
                'deleted_at' => null,
            ],
        ];

        $this->db->table('machines')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.machines','id'), COALESCE((SELECT MAX(id) FROM public.machines), 1))");
    }
}
