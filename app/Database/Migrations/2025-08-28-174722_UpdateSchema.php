<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema extends Migration
{
    public function up()
    {
        // Pricelist: drop subcon_id, tambah name
        $this->forge->dropColumn('pricelists', 'subcon_id');
        $this->forge->addColumn('pricelists', [
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'after'      => 'id', // opsional, letakkan setelah kolom id
            ],
        ]);

        // Product: tambah subcon_id
        $this->forge->addColumn('products', [
            'subcon_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id',
            ],
        ]);

        // Material: tambah subcon_id
        $this->forge->addColumn('materials', [
            'subcon_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id',
            ],
        ]);

        // Services: tambah subcon_id
        $this->forge->addColumn('services', [
            'subcon_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id',
            ],
        ]);

        // Transaction: buat table baru
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'name_sj' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'status_sj' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'status_accept_item' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'status_production' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'status_fg' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'status_bill' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'comment'    => '0=belum,1=proses,2=selesai',
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('transactions');

        // Finished_goods: buat table baru
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'transaction_id' => [
                'type'     => 'INT',
                'unsigned' => true,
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
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('transaction_id', 'transactions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('finished_goods');
    }

    public function down()
    {
        // rollback finished_goods
        $this->forge->dropTable('finished_goods', true);

        // rollback transaction
        $this->forge->dropTable('transactions', true);

        // rollback product
        $this->forge->dropColumn('products', 'subcon_id');

        // rollback material
        $this->forge->dropColumn('materials', 'subcon_id');

        // rollback services
        $this->forge->dropColumn('services', 'subcon_id');

        // rollback pricelist
        $this->forge->dropColumn('pricelists', 'name');
        $this->forge->addColumn('pricelists', [
            'subcon_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
        ]);
    }
}
