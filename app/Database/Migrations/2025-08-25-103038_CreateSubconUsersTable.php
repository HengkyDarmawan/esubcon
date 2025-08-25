<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSubconUsersTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'subcon_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'status' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => false,
                'default' => 'active',
            ],
            'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
            'updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        ]);

        $this->forge->addKey('id', true);

        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('subcon_id', 'subcons', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('subcon_users');

        $this->db->query("ALTER TABLE subcon_users ADD CONSTRAINT subcon_users_status_check CHECK (status IN ('active', 'banned'));");
    }

    public function down()
    {
        $this->forge->dropTable('subcon_users');
    }
}
