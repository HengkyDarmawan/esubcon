<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SubconsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'code' => 'SC000003',
                'name' => 'PT. IRC INOAC INDONESIA',
                'email' => 'irc@gmail.com',
                'phone' => '(021) 3500098, Factory: (021) 5903299',
                'address' => 'Jl. Hayam Wuruk No.8 Wisma Hayam Wuruk Lt.7, Kebon Kelapa Gambir Jakarta Pusat DKI Jakarta 10120',
                'created_at' => '2025-10-18 22:56:15',
                'updated_at' => '2025-10-27 09:17:43',
                'created_by' => null,
                'updated_by' => null,
                'main' => '1',
            ],
            [
                'id' => '2',
                'code' => 'SC000002',
                'name' => 'YONGAN INDOMAJU',
                'email' => 'ola@example.com',
                'phone' => '0215901301',
                'address' => 'KOMPLEKS INDUSTRI GAJAH TUNGGAL',
                'created_at' => null,
                'updated_at' => null,
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
            ],
            [
                'id' => '3',
                'code' => 'SC000001',
                'name' => 'Subcon tes',
                'email' => 'polish@example.com',
                'phone' => '123123123',
                'address' => 'Oke',
                'created_at' => null,
                'updated_at' => '2026-05-07 13:58:18',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
            ],
            [
                'id' => '30',
                'code' => 'SCTes',
                'name' => 'Tes',
                'email' => 'tes@gmail.com',
                'phone' => '083838',
                'address' => '-',
                'created_at' => '2025-11-16 21:40:25',
                'updated_at' => '2025-11-16 21:40:25',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
            ],
            [
                'id' => '31',
                'code' => 'SB001',
                'name' => 'Subcon 1',
                'email' => 'subcon1@gmail.com',
                'phone' => '085',
                'address' => '-',
                'created_at' => '2026-05-07 13:58:56',
                'updated_at' => '2026-05-07 13:58:56',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
            ],
            [
                'id' => '32',
                'code' => 'SB002',
                'name' => 'Subcon 2',
                'email' => 'subcon2@gmail.com',
                'phone' => '085',
                'address' => '-',
                'created_at' => '2026-05-07 13:59:16',
                'updated_at' => '2026-05-07 13:59:16',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
            ],
            [
                'id' => '33',
                'code' => 'P-001',
                'name' => 'Perusahaan 1',
                'email' => 'p001@gmail.com',
                'phone' => '08',
                'address' => '-',
                'created_at' => '2026-05-14 13:27:37',
                'updated_at' => '2026-05-14 13:27:37',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
            ],
            [
                'id' => '34',
                'code' => 'P-002',
                'name' => 'Perusahaan 2',
                'email' => 'P002@gmail.com',
                'phone' => '08',
                'address' => '-',
                'created_at' => '2026-05-14 13:28:02',
                'updated_at' => '2026-05-14 13:28:02',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
            ],
        ];

        $this->db->table('subcons')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.subcons','id'), COALESCE((SELECT MAX(id) FROM public.subcons), 1))");
    }
}
