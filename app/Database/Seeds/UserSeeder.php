<?php

namespace App\Database\Seeds;

use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $roleAdminId    = (new RoleModel())->asArray()->where('name', 'admin')->first()['id'];
        $rolePenjahitId = (new RoleModel())->asArray()->where('name', 'penjahit')->first()['id'];

        $data = [
            [
                'username'   => 'admin',
                'email'      => 'admin@example.com',
                'password'   => password_hash('12345', PASSWORD_DEFAULT),
                'role_id'       => $roleAdminId,
                'telp'       => '081234567890',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'username'   => 'penjahit',
                'email'      => 'penjahit@example.com',
                'password'   => password_hash('12345', PASSWORD_DEFAULT),
                'role_id'       => $rolePenjahitId,
                'telp'       => '081298765432',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        ];

        $this->db->table('users')->insertBatch($data);
    }
}
