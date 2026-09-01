<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema9 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'qty_temporary' => [
                'type'       => 'INT',
                'null' => true
            ],
        ]);
        $this->forge->addColumn('materials', [
            'qty_temporary' => [
                'type'       => 'INT',
                'null' => true
            ],
        ]);

        $this->forge->addColumn('transactions', [
            'generate_po_material_subcon_by' => [
                'type' => 'INT',
                'unsigned' => true
            ],
            'confirm_po_material_subcon_by' => [
                'type' => 'INT',
                'unsigned' => true
            ],
            'confirm_po_material_irc_by' => [
                'type' => 'INT',
                'unsigned' => true
            ],
            'finished_irc_by' => [
                'type' => 'INT',
                'unsigned' => true
            ],
            'generate_po_material_subcon_at' => [
                'type' => 'TIMESTAMP', 
                'null' => true
            ],
            'confirm_po_material_subcon_at' => [
                'type' => 'TIMESTAMP', 
                'null' => true
            ],
            'confirm_po_material_irc_at' => [
                'type' => 'TIMESTAMP', 
                'null' => true
            ],
            'finished_irc_at' => [
                'type' => 'TIMESTAMP', 
                'null' => true
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
