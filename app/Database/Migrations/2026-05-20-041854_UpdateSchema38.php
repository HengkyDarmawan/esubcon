<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema38 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                   => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'delivery_material_id'  => ['type' => 'INT', 'unsigned' => true],
            'material_id'           => ['type' => 'INT', 'unsigned' => true],
            'qty'                  => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'qty_received'         => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'created_at'           => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'           => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('delivery_material_id', 'delivery_materials', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('material_id', 'main_product_details', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('delivery_material_details');
    }

    public function down()
    {
        $this->forge->dropTable('delivery_material_details');
    }
}