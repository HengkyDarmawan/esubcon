<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema21 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('material_order_details', [
            'quantity_available' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
