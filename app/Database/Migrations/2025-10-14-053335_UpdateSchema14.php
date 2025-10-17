<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema14 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('material_transactions', [
            'price'         => ['type' => 'NUMERIC', 'constraint' => '12,2', 'default' => 0],
        ]);

        $this->forge->addColumn('product_transactions', [
            'price'         => ['type' => 'NUMERIC', 'constraint' => '12,2', 'default' => 0],
        ]);
    }

    public function down()
    {
        //
    }
}
