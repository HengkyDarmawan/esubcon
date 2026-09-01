<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddColumnsToTransactions2 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('transactions', [
            'date' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'vendor' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'subcon_id' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);

        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'transaction_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'code' => [
                'type'     => 'VARCHAR',
                'constraint' => 150,
                'unsigned' => true,
            ],
            'qty' => [
                'type'     => 'int',
                'unsigned' => true,
            ],
            'description' => [
                'type'     => 'VARCHAR',
                'constraint' => 150,
                'unsigned' => true,
            ],
            'total' => [
                'type'     => 'int',
                'unsigned' => true,
            ],
            'balance' => [
                'type'     => 'int',
                'unsigned' => true,
            ],
            'detail' => [
                'type'     => 'VARCHAR',
                'constraint' => 500,
                'unsigned' => true,
            ],
            'product_id' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'product_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'product_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],  
            'created_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('transaction_details');
    }

    public function down()
    {
        $this->forge->dropColumn('transactions', 'date');
        $this->forge->dropTable('transaction_details', true);
    }
}
