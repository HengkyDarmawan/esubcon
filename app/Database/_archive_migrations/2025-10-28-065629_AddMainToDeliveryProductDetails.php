<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMainToDeliveryProductDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('second_products', [
            'main' => [
                'type'       => 'INT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'comment'    => '0 = clone, 1 = original',
                'after'      => 'product_id'
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('second_products', 'main');
    }
}
