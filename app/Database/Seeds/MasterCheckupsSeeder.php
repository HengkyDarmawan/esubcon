<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MasterCheckupsSeeder extends Seeder
{
    public function run()
    {
        $data = [
        ];

        // ponytail: tabel kosong di DB live saat generate
        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.master_checkups','id'), COALESCE((SELECT MAX(id) FROM public.master_checkups), 1))");
    }
}
