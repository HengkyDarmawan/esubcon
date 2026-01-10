<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema23 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'category'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'unit_id'        => ['type' => 'INT', 'constraint' => 100, 'null' => true],
            'quantity'       => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'note'           => ['type' => 'TEXT', 'null' => true],
            'created_by'     => ['type' => 'INT','unsigned' => true, 'null' => true],
            'updated_by'     => ['type' => 'INT','unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('main_products');        
    }

    public function down()
    {
        $this->forge->dropTable('main_products');
    }
}
