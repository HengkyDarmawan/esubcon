<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema30 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'number'        => ['type' => 'VARCHAR','constraint' => 255, 'null' => true],
            'subcon_id'     => ['type' => 'INT', 'null' => true],
            'start_date'    => ['type' => 'DATE', 'null' => true],
            'end_date'      => ['type' => 'DATE', 'null' => true],
            'status'        => ['type' => 'INT', 'default' => 1],
            'created_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'updated_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('subcon_id', 'subcons','id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('main_pricelist_services');
    }

    public function down()
    {
        $this->forge->dropTable('main_pricelist_services');
    }
}
