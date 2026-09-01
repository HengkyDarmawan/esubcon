<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDeliveryProductDetailsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                   => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'delivery_product_id'  => ['type' => 'INT', 'unsigned' => true],
            'product_id'           => ['type' => 'INT', 'unsigned' => true],
            'qty'                  => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'created_at'           => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'           => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('delivery_product_id', 'delivery_products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('delivery_product_details');
    }

    public function down()
    {
        $this->forge->dropTable('delivery_product_details');
    }
}