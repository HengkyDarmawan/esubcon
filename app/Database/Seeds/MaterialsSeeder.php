<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MaterialsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'code' => 'MT000001',
                'name' => 'Benang',
                'quantity' => '20000.00',
                'unit_id' => '1',
                'created_at' => null,
                'updated_at' => null,
                'subcon_id' => '1',
                'qty_temporary' => '0',
            ],
            [
                'id' => '2',
                'code' => 'MT000002',
                'name' => 'Kain',
                'quantity' => '20000.00',
                'unit_id' => '1',
                'created_at' => null,
                'updated_at' => null,
                'subcon_id' => '1',
                'qty_temporary' => '0',
            ],
            [
                'id' => '3',
                'code' => 'MT000003',
                'name' => 'Benang',
                'quantity' => '20000.00',
                'unit_id' => '2',
                'created_at' => null,
                'updated_at' => null,
                'subcon_id' => '1',
                'qty_temporary' => '0',
            ],
            [
                'id' => '6',
                'code' => 'MT000004',
                'name' => 'Karet',
                'quantity' => '20000.00',
                'unit_id' => '1',
                'created_at' => null,
                'updated_at' => '2026-02-12 15:35:29',
                'subcon_id' => '1',
                'qty_temporary' => '4000',
            ],
            [
                'id' => '7',
                'code' => 'MT000005',
                'name' => 'Resleting',
                'quantity' => '20000.00',
                'unit_id' => '1',
                'created_at' => null,
                'updated_at' => '2026-02-12 15:35:29',
                'subcon_id' => '2',
                'qty_temporary' => '-89555',
            ],
            [
                'id' => '8',
                'code' => 'MT000006',
                'name' => 'Bumbu Basah Indomie',
                'quantity' => '20000.00',
                'unit_id' => '4',
                'created_at' => null,
                'updated_at' => '2026-02-12 15:35:29',
                'subcon_id' => '1',
                'qty_temporary' => '-89555',
            ],
            [
                'id' => '9',
                'code' => 'MT000007',
                'name' => 'Bumbu Kering Indomie',
                'quantity' => '1500.00',
                'unit_id' => '4',
                'created_at' => null,
                'updated_at' => null,
                'subcon_id' => '1',
                'qty_temporary' => '0',
            ],
            [
                'id' => '14',
                'code' => 'MT000009',
                'name' => '123',
                'quantity' => '1500.00',
                'unit_id' => '2',
                'created_at' => null,
                'updated_at' => '2026-05-30 11:32:12',
                'subcon_id' => '2',
                'qty_temporary' => '-1500',
            ],
            [
                'id' => '15',
                'code' => 'MT000010',
                'name' => '12',
                'quantity' => '0.00',
                'unit_id' => '3',
                'created_at' => null,
                'updated_at' => null,
                'subcon_id' => '2',
                'qty_temporary' => '0',
            ],
            [
                'id' => '16',
                'code' => 'M-air',
                'name' => 'Air',
                'quantity' => '2400.00',
                'unit_id' => '5',
                'created_at' => null,
                'updated_at' => '2026-05-30 11:32:12',
                'subcon_id' => '2',
                'qty_temporary' => '-1600',
            ],
            [
                'id' => '17',
                'code' => 'M-bubuk',
                'name' => 'Bubuk Kopi',
                'quantity' => '1400.00',
                'unit_id' => '5',
                'created_at' => null,
                'updated_at' => '2026-02-14 09:22:40',
                'subcon_id' => '2',
                'qty_temporary' => '1400',
            ],
            [
                'id' => '18',
                'code' => 'M-Gula',
                'name' => 'Gula',
                'quantity' => '1400.00',
                'unit_id' => '5',
                'created_at' => null,
                'updated_at' => '2026-02-14 09:22:40',
                'subcon_id' => '2',
                'qty_temporary' => '1400',
            ],
        ];

        $this->db->table('materials')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.materials','id'), COALESCE((SELECT MAX(id) FROM public.materials), 1))");
    }
}
