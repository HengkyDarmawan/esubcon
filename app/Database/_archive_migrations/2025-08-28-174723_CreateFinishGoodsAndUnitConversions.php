<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFinishGoodsAndUnitConversions extends Migration
{
    public function up()
    {
        // finish_goods
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'product_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'quantity' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'default'    => 0,
            ],
            'subcon_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('finish_goods');

        // unit_conversions
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'unit_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'unit_id2' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'ratio' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,4',
                'default'    => 1.0000,
            ],
            'ratio2' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,4',
                'default'    => 1.0000,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('unit_id', 'units', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('unit_id2', 'units', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('unit_conversions');
    }

    public function down()
    {
        $this->forge->dropTable('finish_goods', true);
        $this->forge->dropTable('unit_conversions', true);
    }
}
