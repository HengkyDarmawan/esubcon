<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema20 extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('checkups', [
            'confirm1_at' => [
                'type' => 'TIMESTAMP',
            ],
            'confirm2_at' => [
                'type' => 'TIMESTAMP',
            ],
            'confirm3_at' => [
                'type' => 'TIMESTAMP',
            ],
        ]);
        $this->forge->addColumn('checkups', [
            'note1' => ['type' => 'text', 'null' => true],
            'note2' => ['type' => 'text', 'null' => true],
            'note3' => ['type' => 'text', 'null' => true],
        ]);
    }

    public function down()
    {
        //
    }
}
