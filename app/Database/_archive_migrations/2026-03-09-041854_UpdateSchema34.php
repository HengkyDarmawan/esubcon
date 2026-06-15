<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema34 extends Migration
{
    public function up()
    {
        $this->forge->dropColumn('material_order_details', 'material_id');
        $this->forge->dropColumn('material_order_details', 'product_id');

        $this->forge->addColumn('material_order_details', [
            'material_id' => ['type' => 'int'],
            'product_id' => ['type' => 'int'],
        ]);
    }

    public function down()
    {

    }
}