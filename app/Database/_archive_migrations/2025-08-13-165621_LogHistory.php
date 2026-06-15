<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class LogHistory extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => [
                'type'           => 'SERIAL',
                'null'           => false
            ],
            'user_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => false,
            ],
            'action'    => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'           => false,
                'comment'    => 'GET, POST, UPDATE, DELETE, PATCH'
            ],
            'table'    => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'           => false
            ],
            'created_at'  => [
                'type' => 'TIMESTAMP',
                'null' => true,
                'default' => 'NOW()'
            ],
            'updated_at'  => [
                'type' => 'TIMESTAMP',
                'null' => true
            ]
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('log_histories');
    }

    public function down()
    {
        $this->forge->dropTable('log_histories');
    }
}
