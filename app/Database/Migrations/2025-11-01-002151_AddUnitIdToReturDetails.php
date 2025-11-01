<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUnitIdToReturDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('retur_details', [
            'unit_id' => [
                'type' => 'INT',
                'null' => true,
                'after' => 'product_id',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('retur_details', 'unit_id');
    }
}
