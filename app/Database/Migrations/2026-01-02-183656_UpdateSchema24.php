<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema24 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'main_product_id'=> ['type' => 'INT', 'constraint' => 100],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'date'           => ['type' => 'DATE', 'default' => null],
            'subcon_id'      => ['type' => 'INT', 'constraint' => 100],
            'price'          => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'note'           => ['type' => 'TEXT', 'null' => true],
            'expired_date'   => ['type' => 'DATE', 'default' => null],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_by'     => ['type' => 'INT','unsigned' => true, 'null' => true],
            'updated_by'     => ['type' => 'INT','unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('main_product_id', 'main_products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('subcon_id', 'subcons', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('main_boms');        
    }

    public function down()
    {
        $this->forge->dropTable('main_boms');
    }
}
