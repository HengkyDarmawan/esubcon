<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema18 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('subcons', [
            'main' => ['type' => 'integer', 'default' => 0],
        ]);
        $this->forge->addColumn('material_transactions', [
            'price2'         => ['type' => 'NUMERIC', 'constraint' => '12,2', 'default' => 0],
        ]);
        $this->forge->modifyColumn('subcons', [
            'phone' => [
                'type' => 'VARCHAR',
                'constraint' => 255
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
