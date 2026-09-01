<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransactionIdToDeliveryProductDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('delivery_product_details', [
            'transaction_id' => [
                'type'    => 'INT',
                'null'    => true,
                'default' => null,
            ],
        ]);

        $this->db->query("
            UPDATE delivery_product_details
            SET transaction_id = (
                SELECT transaction_id FROM delivery_products
                WHERE id = delivery_product_details.delivery_product_id
            )
        ");

        $this->db->query("ALTER TABLE delivery_products ALTER COLUMN transaction_id DROP NOT NULL");
    }

    public function down()
    {
        $this->forge->dropColumn('delivery_product_details', 'transaction_id');
    }
}
