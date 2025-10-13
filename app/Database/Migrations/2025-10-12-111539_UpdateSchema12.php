<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema12 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'   => ['type' => 'SERIAL','unsigned' => true,'auto_increment' => true],
            'transaction_id' => ['type' => 'INT','unsigned' => true],
            'material_id' => ['type' => 'INT','unsigned' => true],
            'quantity' => ['type' => 'int','default' => 0],
            'bom_quantity' => ['type' => 'int','default' => 0],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('material_transactions');
    }

    public function down()
    {
        //
    }
}
