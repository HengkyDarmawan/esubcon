<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema33 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('main_product_details', [
            'qty_temporary' => ['type' => 'int', 'default' => 0],
        ]);
    }

    public function down()
    {
        //
    }
}
