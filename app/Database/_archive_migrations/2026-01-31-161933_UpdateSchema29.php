<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema29 extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('main_products', [
            'quantity' => ['type' => 'DECIMAL', 'null' => true]
        ]);
        $this->forge->modifyColumn('main_bom_details', [
            'quantity' => ['type' => 'DECIMAL', 'null' => true]
        ]);
    }

    public function down()
    {
        //
    }
}
