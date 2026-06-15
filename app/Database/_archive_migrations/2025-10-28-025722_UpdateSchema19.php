<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema19 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('transaction_details', [
            'qty_available' => ['type' => 'integer', 'default' => 0],
        ]);
    }

    public function down()
    {
        //
    }
}
