<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema10 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('transactions', [
            'status_cancel' => [
                'type'       => 'INT',
                'default' => 0
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
