<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema25 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'main_bom_id'       => ['type' => 'INT', 'constraint' => 100],
            'main_product_id'   => ['type' => 'INT', 'constraint' => 100],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 100],
            'quantity'          => ['type' => 'INT', 'null' => true],
            'unit_id'           => ['type' => 'INT', 'constraint' => 100],
            'price'             => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'updated_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('main_product_id', 'main_products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('main_bom_id', 'main_boms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('main_bom_details');        
    }

    public function down()
    {
        $this->forge->dropTable('main_bom_details');
    }
}
