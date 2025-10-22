<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddQtyReceivedToDeliveryProductDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('delivery_product_details', [
            'qty_received' => [
                'type' => 'DECIMAL',
                'constraint' => '10,2',
                'default' => 0,
                'null' => false,
                'after' => 'qty'
            ]
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('delivery_product_details', 'qty_received');
    }
}