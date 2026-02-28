<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema32 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('transactions', [
            'straight_cut' => ['type' => 'int', 'default' => 0],
            'transaction_material' => ['type' => 'int', 'default' => 0],
        ]);
    }

    public function down()
    {
        //
    }
}
