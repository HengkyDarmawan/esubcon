<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransactionIdToDeliveryMaterialDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('delivery_material_details', [
            'transaction_id' => [
                'type'    => 'INTEGER',
                'null'    => true,
                'default' => null,
                'after'   => 'delivery_material_id',
            ],
        ]);

        $this->db->query('
            ALTER TABLE delivery_material_details
            ADD CONSTRAINT fk_dmd_transaction
            FOREIGN KEY (transaction_id) REFERENCES transactions(id)
        ');

        // Backfill transaction_id from parent delivery_materials row
        $this->db->query('
            UPDATE delivery_material_details dmd
            SET transaction_id = dm.transaction_id
            FROM delivery_materials dm
            WHERE dm.id = dmd.delivery_material_id
              AND dm.transaction_id IS NOT NULL
        ');

        // Allow delivery_materials to have no single transaction (multi-transaction delivery)
        $this->db->query('ALTER TABLE delivery_materials ALTER COLUMN transaction_id DROP NOT NULL');
    }

    public function down()
    {
        $this->db->query('UPDATE delivery_materials SET transaction_id = (
            SELECT dmd.transaction_id
            FROM delivery_material_details dmd
            WHERE dmd.delivery_material_id = delivery_materials.id
              AND dmd.transaction_id IS NOT NULL
            LIMIT 1
        ) WHERE transaction_id IS NULL');

        $this->db->query('ALTER TABLE delivery_materials ALTER COLUMN transaction_id SET NOT NULL');
        $this->db->query('ALTER TABLE delivery_material_details DROP CONSTRAINT IF EXISTS fk_dmd_transaction');
        $this->forge->dropColumn('delivery_material_details', 'transaction_id');
    }
}
