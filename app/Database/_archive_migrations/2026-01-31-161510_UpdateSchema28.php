<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema28 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'main_product_id'   => ['type' => 'INT', 'null' => true],
            'subcon_id'         => ['type' => 'INT', 'null' => true],
            'quantity'          => ['type' => 'DECIMAL', 'null' => true],
            'created_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'updated_by'        => ['type' => 'INT','unsigned' => true, 'null' => true],
            'created_at'        => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'        => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('main_product_id', 'main_products','id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('subcon_id', 'subcons','id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('main_product_details');
    }

    public function down()
    {
        $this->forge->dropTable('main_product_details');
    }
}
