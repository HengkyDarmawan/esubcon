<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema5 extends Migration
{
    public function up()
    {

        $this->forge->dropColumn('services', 'pricelist_id');
        $this->forge->addColumn('services', [
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
