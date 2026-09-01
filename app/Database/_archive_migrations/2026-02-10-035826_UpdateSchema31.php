<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema31 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'main_pricelist_id' => ['type' => 'INT', 'null' => true],
            'main_product_id'   => ['type' => 'INT', 'null' => true],
            'cutting'           => ['type' => 'INT', 'null' => true],
            'packing'           => ['type' => 'INT', 'null' => true],
            'finishing'         => ['type' => 'INT', 'null' => true],
            'checking'          => ['type' => 'INT', 'null' => true],
            'status'            => ['type' => 'INT', 'default' => 1],
            'created_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'updated_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('main_product_id', 'main_products','id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('main_pricelist_id', 'main_pricelists','id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('main_pricelist_service_details');
    }

    public function down()
    {
        $this->forge->dropTable('main_pricelist_service_details');
    }
}
