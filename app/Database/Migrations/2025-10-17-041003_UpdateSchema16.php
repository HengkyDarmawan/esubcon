<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema16 extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('materials', [
            'quantity' => [
                'type' => 'numeric',
                'constraint' => '15,2',
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
