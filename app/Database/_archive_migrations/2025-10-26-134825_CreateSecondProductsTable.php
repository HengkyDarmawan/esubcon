<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSecondProductsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'unit_id'     => ['type' => 'INT', 'unsigned' => true],
            'subcon_id'     => ['type' => 'INT', 'unsigned' => true],
            'quantity'   => ['type' => 'DECIMAL','constraint' => '15,2', 'default' => 0],
            'created_at'  => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'  => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('subcon_id', 'subcons', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('second_products');
    }

    public function down()
    {
        $this->forge->dropTable('second_products');
    }
}
