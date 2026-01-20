<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema27 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'main_pricelist_id' => ['type' => 'INT', 'null' => true],
            'main_product_id' => ['type' => 'INT', 'null' => true],
            'compound_price' => ['type' => 'INT', 'null' => true],
            'berat_bahan' => ['type' => 'INT', 'null' => true],
            'harga_material' => ['type' => 'INT', 'null' => true],
            'harga_proses' => ['type' => 'INT', 'null' => true],
            'harga_check' => ['type' => 'INT', 'null' => true],
            'harga_pack' => ['type' => 'INT', 'null' => true],
            'harga_reject' => ['type' => 'INT', 'null' => true],
            'harga_oh_cost' => ['type' => 'INT', 'null' => true],
            'grand_total_price' => ['type' => 'INT', 'null' => true],
            'total_price' => ['type' => 'INT', 'null' => true],
            'status'        => ['type' => 'INT', 'default' => 1],
            'created_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'updated_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('main_product_id', 'main_products','id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('main_pricelist_id', 'main_pricelists','id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('main_pricelist_details');
    }

    public function down()
    {
        $this->forge->dropTable('main_pricelist_details');
    }
}
