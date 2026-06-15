<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EmployeesSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'code' => 'E-1',
                'name' => 'Employee 1',
                'position' => 'Lead',
                'notes' => '-',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2025-10-11 21:45:31',
                'updated_at' => '2025-10-11 21:45:31',
            ],
            [
                'id' => '2',
                'code' => 'E-2',
                'name' => 'Employee 2',
                'position' => 'Co Lead',
                'notes' => '-',
                'created_by' => '1',
                'updated_by' => '1',
                'created_at' => '2025-10-11 21:45:47',
                'updated_at' => '2025-10-11 21:45:47',
            ],
        ];

        $this->db->table('employees')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.employees','id'), COALESCE((SELECT MAX(id) FROM public.employees), 1))");
    }
}
