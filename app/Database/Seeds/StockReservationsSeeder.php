<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class StockReservationsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '3',
                'material_id' => '14',
                'transaction_id' => '421',
                'material_order_detail_id' => '322',
                'qty_reserved' => '5.00',
                'status' => 'active',
                'released_reason' => null,
                'released_at' => null,
                'created_at' => '2026-06-15 15:25:18',
                'updated_at' => '2026-06-15 15:25:18',
            ],
            [
                'id' => '4',
                'material_id' => '16',
                'transaction_id' => '421',
                'material_order_detail_id' => '323',
                'qty_reserved' => '1.00',
                'status' => 'active',
                'released_reason' => null,
                'released_at' => null,
                'created_at' => '2026-06-15 15:25:18',
                'updated_at' => '2026-06-15 15:25:18',
            ],
        ];

        $this->db->table('stock_reservations')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.stock_reservations','id'), COALESCE((SELECT MAX(id) FROM public.stock_reservations), 1))");
    }
}
