<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema4 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('material_order_details', [
            'quantity_ordered2' => [
                'type' => 'NUMERIC', 
                'constraint' => '12,2',
                'default'    => 0
            ],
            'unit1' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null' => true
            ],
            'unit2' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null' => true
            ],
        ]);

        $this->forge->addColumn('services', [
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null' => true
            ],
        ]);

        $this->forge->addColumn('pricelists', [
            'service_id' => [
                'type'       => 'INT',
                'null' => true
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
