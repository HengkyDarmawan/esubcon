<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDeliveryProductsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'date'           => ['type' => 'DATE', 'null' => false],
            'transaction_id' => ['type' => 'INT', 'constraint' => 100],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('transaction_id', 'transactions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('delivery_products');
        
        $this->db->query("ALTER TABLE delivery_products ADD CONSTRAINT check_status CHECK (status IN ('pending', 'confirm'))");
    }

    public function down()
    {
        $this->forge->dropTable('delivery_products');
    }
}