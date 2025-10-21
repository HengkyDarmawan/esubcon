<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema15 extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('products', [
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
