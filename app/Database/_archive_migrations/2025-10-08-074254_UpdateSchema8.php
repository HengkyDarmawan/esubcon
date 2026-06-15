<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema8 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('material_order_details', [
            'notes_received' => [
                'type'       => 'text',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
