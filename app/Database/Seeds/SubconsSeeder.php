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
                'phone' => 'Telepon : (021) 3500909, Factory : (021) 5903929',
                'address' => 'Jl. Hayam Wuruk No.8 Wisma Hayam Wuruk Lt. 7 Kebon Kelapa Gambir Jakarta Pusat DKI Jakarta 10120',
                'created_at' => '2025-10-18 22:56:15',
                'updated_at' => '2026-06-18 14:52:02',
                'created_by' => null,
                'updated_by' => null,
                'main' => '1',
                'deleted_at' => null,
                'npwp' => '-',
                'fax' => '-',
                'sk_pengukuhan' => '-',
            ],
            [
                'id' => '2',
                'code' => 'SC000002',
                'name' => 'YONGAN INDOMAJU',
                'email' => 'ola@example.com',
                'phone' => '0215901301',
                'address' => 'KOMPLEKS INDUSTRI GAJAH TUNGGAL',
                'created_at' => null,
                'updated_at' => '2026-06-18 16:45:47',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
                'deleted_at' => '2026-06-18 16:45:47',
                'npwp' => null,
                'fax' => null,
                'sk_pengukuhan' => null,
            ],
            [
                'id' => '35',
                'code' => 'WKI',
                'name' => 'PT WASA KHARISMA INDONESIA',
                'email' => 'wasa.kharisma@wki.office.com',
                'phone' => '08225674532',
                'address' => 'bunder km 11 cikupa tangerang',
                'created_at' => '2026-06-16 17:09:28',
                'updated_at' => '2026-06-16 17:09:28',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
                'deleted_at' => null,
                'npwp' => null,
                'fax' => null,
                'sk_pengukuhan' => null,
            ],
            [
                'id' => '37',
                'code' => 'NEXA-001',
                'name' => 'PT NEXA',
                'email' => 'nexa@gmail.com',
                'phone' => '082186629996',
                'address' => 'jakarta',
                'created_at' => '2026-06-18 10:23:52',
                'updated_at' => '2026-06-18 10:23:52',
                'created_by' => null,
                'updated_by' => null,
                'main' => '0',
                'deleted_at' => null,
                'npwp' => '088',
                'fax' => '757',
                'sk_pengukuhan' => '',
            ],
        ];

        $this->db->table('subcons')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.subcons','id'), COALESCE((SELECT MAX(id) FROM public.subcons), 1))");
    }
}
