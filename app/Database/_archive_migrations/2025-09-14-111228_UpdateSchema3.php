<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema3 extends Migration
{
    public function up()
    {
        $this->forge->dropColumn('products', 'pricelist_id');

        $this->forge->addColumn('pricelists', [
            'product_id' => [
                'type'       => 'INT',
                'null' => true
            ],
            'material_id' => [
                'type'       => 'INT',
                'null' => true
            ],
        ]);

        // $this->forge->addField([
        //     'id'          => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
        //     'main_unit_id'    => ['type' => 'INT', 'unsigned' => true],
        //     'second_unit_id'    => ['type' => 'INT', 'unsigned' => true],
        //     'amount'    => ['type' => 'INT', 'null' => true],
        //     'created_at'  => ['type' => 'TIMESTAMP', 'null' => true],
        //     'updated_at'  => ['type' => 'TIMESTAMP', 'null' => true],
        // ]);
        // $this->forge->addKey('id', true);
        // $this->forge->addForeignKey('main_unit_id', 'units', 'id', 'CASCADE', 'CASCADE');
        // $this->forge->addForeignKey('second_unit_id', 'units', 'id', 'CASCADE', 'CASCADE');
        // $this->forge->createTable('unit_conversions');
        
    }

    public function down()
    {
        //
    }
}
