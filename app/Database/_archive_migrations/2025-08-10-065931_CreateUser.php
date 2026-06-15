<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsers extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => [
                'type'           => 'SERIAL',
                'null'           => false
            ],
            'role_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => false,
            ],
            'username'    => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'unique'     => true
            ],
            'email'       => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'unique'     => true
            ],
            'password'    => [
                'type'       => 'VARCHAR',
                'constraint' => 255
            ],
            'telp'        => [
                'type'       => 'VARCHAR',
                'constraint' => 20
            ],
            // 'activated'   => [
            //     'type'       => 'SMALLINT',
            //     'default'    => 0
            // ],
            // 'verified'    => [
            //     'type'       => 'SMALLINT',
            //     'default'    => 0
            // ],
            'created_at'  => [
                'type' => 'TIMESTAMP',
                'null' => true
            ],
            'updated_at'  => [
                'type' => 'TIMESTAMP',
                'null' => true
            ]
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('users');
    }

    public function down()
    {
        $this->forge->dropTable('users');
    }
}
