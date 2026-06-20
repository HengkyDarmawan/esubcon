<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TransactionReportsSeeder extends Seeder
{
    public function run()
    {
        $data = [
        ];

        // ponytail: tabel kosong di DB live saat generate
        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.transaction_reports','id'), COALESCE((SELECT MAX(id) FROM public.transaction_reports), 1))");
    }
}
