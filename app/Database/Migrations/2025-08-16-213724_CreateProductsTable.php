<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProductsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'unit_id'     => ['type' => 'INT', 'unsigned' => true],
            'parent_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'is_active'   => ['type' => 'BOOLEAN', 'default' => true],
            'pricelist_id'=> ['type' => 'INT', 'unsigned' => true],
            'created_at'  => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'  => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('pricelist_id', 'pricelists', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('parent_id', 'products', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('products');
    }

    public function down()
    {
        $this->forge->dropTable('products');
    }
}
