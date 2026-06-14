<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStockReservationsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                       => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'material_id'              => ['type' => 'INT', 'unsigned' => true],
            'transaction_id'           => ['type' => 'INT', 'unsigned' => true],
            'material_order_detail_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'qty_reserved'             => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'status'                   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'released_reason'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'released_at'              => ['type' => 'TIMESTAMP', 'null' => true],
            'created_at'               => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'               => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['material_id', 'status']);
        $this->forge->addKey(['transaction_id']);
        $this->forge->addForeignKey('material_id', 'main_product_details', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('transaction_id', 'transactions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('stock_reservations');
    }

    public function down()
    {
        $this->forge->dropTable('stock_reservations');
    }
}
