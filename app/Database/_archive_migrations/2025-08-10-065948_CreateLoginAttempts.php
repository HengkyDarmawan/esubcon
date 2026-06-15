<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoginAttempts extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => [
                'type'           => 'SERIAL',
                'null'           => false
            ],
            'ip_address'      => [
                'type'       => 'VARCHAR',
                'constraint' => 45
            ],
            'email'        => [
                'type'       => 'VARCHAR',
                'constraint' => 50
            ],
            'attempts'        => [
                'type'       => 'INT',
                'default'    => 0
            ],
            'last_attempt_at' => [
                'type' => 'TIMESTAMP',
                'null' => true
            ]
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('login_attempts');
    }

    public function down()
    {
        $this->forge->dropTable('login_attempts');
    }
}
