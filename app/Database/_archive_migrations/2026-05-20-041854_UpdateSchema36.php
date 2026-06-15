<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema36 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'checkup_id'       => ['type' => 'INT'],
            'master_checkup_id'       => ['type' => 'INT'],
            'note'              => ['type' => 'text'],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('checkup_id', 'checkups', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('master_checkup_id', 'master_checkups', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('ng_checkups');
    }

    public function down()
    {
        $this->forge->dropTable('ng_checkups');
    }
}
