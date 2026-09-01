<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UsersSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '1',
                'role_id' => '1',
                'username' => 'admin',
                'email' => 'admin@gmail.com',
                'password' => '$2y$10$TAU3JV1BPxh9YSuK.Ek3nOJ2sz02uTx1NPhAC5A3NQWtWRGmn5sbK',
                'telp' => '081234567890',
                'created_at' => '2025-08-13 19:32:18',
                'updated_at' => '2025-11-10 17:38:21',
                'reset_token' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '2',
                'role_id' => '2',
                'username' => 'adminwki',
                'email' => 'penjahit@gmail.com',
                'password' => '$2y$12$d5uhwt1mHby20H.Qc5.zGOwYbao.zV5Pp5KYtvtcy6XyZbbQ2IHG2',
                'telp' => '0811111111',
                'created_at' => '2025-08-13 19:32:18',
                'updated_at' => '2026-06-16 18:43:59',
                'reset_token' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '6',
                'role_id' => '2',
                'username' => 'penjahit2',
                'email' => 'penjahit2@example.com',
                'password' => '$2y$10$SEbO9J5/j1z6KTsAT90oLeqAuHyBlwr7jisOpMk5UEZDS0PzX4ht.',
                'telp' => '129381237843',
                'created_at' => null,
                'updated_at' => '2025-11-01 15:34:36',
                'reset_token' => null,
                'deleted_at' => null,
            ],
            [
                'id' => '24',
                'role_id' => '13',
                'username' => 'admincheckup2',
                'email' => 'rizkydharma111@gmail.com',
                'password' => '$2y$10$TAU3JV1BPxh9YSuK.Ek3nOJ2sz02uTx1NPhAC5A3NQWtWRGmn5sbK',
                'telp' => '123',
                'created_at' => '2025-11-22 19:28:15',
                'updated_at' => '2025-12-13 01:40:58',
                'reset_token' => 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpYXQiOjE3NjU1NjQ4NTgsImV4cCI6MTc2NTU2ODQ1OCwiZGF0YSI6eyJpZCI6IjI0IiwiZW1haWwiOiJyaXpreWRoYXJtYTExMUBnbWFpbC5jb20ifX0.doUze91PvDohhGhx0sNLFCnTQReJMBYwm3EAalkchXs',
                'deleted_at' => null,
            ],
            [
                'id' => '25',
                'role_id' => '14',
                'username' => 'admincheckup3',
                'email' => 'admincheckup3@gmail.com',
                'password' => '$2y$10$TAU3JV1BPxh9YSuK.Ek3nOJ2sz02uTx1NPhAC5A3NQWtWRGmn5sbK',
                'telp' => '12',
                'created_at' => '2025-11-22 19:28:31',
                'updated_at' => '2025-11-22 19:28:31',
                'reset_token' => null,
                'deleted_at' => null,
            ],
        ];

        $this->db->table('users')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.users','id'), COALESCE((SELECT MAX(id) FROM public.users), 1))");
    }
}
