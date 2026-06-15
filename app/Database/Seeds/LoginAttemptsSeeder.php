<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class LoginAttemptsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'id' => '11',
                'ip_address' => '::1',
                'email' => 'admincheckup2@gmail.coma',
                'attempts' => '1',
                'last_attempt_at' => null,
            ],
            [
                'id' => '12',
                'ip_address' => '::1',
                'email' => 'adminchecked3@gmail.com',
                'attempts' => '1',
                'last_attempt_at' => null,
            ],
            [
                'id' => '13',
                'ip_address' => '::1',
                'email' => 'adminchecke3@gmail.com',
                'attempts' => '1',
                'last_attempt_at' => null,
            ],
            [
                'id' => '14',
                'ip_address' => '::1',
                'email' => 'admincheck3@gmail.com',
                'attempts' => '1',
                'last_attempt_at' => null,
            ],
        ];

        $this->db->table('login_attempts')->insertBatch($data);

        // Reset sequence so subsequent inserts continue past seeded ids
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.login_attempts','id'), COALESCE((SELECT MAX(id) FROM public.login_attempts), 1))");
    }
}
