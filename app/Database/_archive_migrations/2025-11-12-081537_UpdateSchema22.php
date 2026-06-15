<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema22 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'service_id' => [
                'type' => 'INT',
                'null' => true,
            ],
        ]);
        $this->forge->addColumn('delivery_product_details', [
            'price' => [
                'type' => 'INT',
                'null' => true,
            ],
            'price_service' => [
                'type' => 'INT',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        //
    }
}
