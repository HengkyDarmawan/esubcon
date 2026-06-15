<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema35 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 100],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->createTable('master_checkups');
    }

    public function down()
    {
        $this->forge->dropTable('master_checkups');
    }
}
