<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddManualFlagsToMaterialOrderDetails extends Migration
{
    public function up()
    {
        $fields = [];
        if (!$this->db->fieldExists('is_manual', 'material_order_details')) {
            $fields['is_manual'] = ['type' => 'BOOLEAN', 'default' => false, 'null' => false];
        }
        if (!$this->db->fieldExists('is_others_material', 'material_order_details')) {
            $fields['is_others_material'] = ['type' => 'BOOLEAN', 'default' => false, 'null' => false];
        }
        if (!$this->db->fieldExists('material_name', 'material_order_details')) {
            $fields['material_name'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true];
        }

        if (!empty($fields)) {
            $this->forge->addColumn('material_order_details', $fields);
        }
    }

    public function down()
    {
        foreach (['is_manual', 'is_others_material', 'material_name'] as $col) {
            if ($this->db->fieldExists($col, 'material_order_details')) {
                $this->forge->dropColumn('material_order_details', $col);
            }
        }
    }
}
