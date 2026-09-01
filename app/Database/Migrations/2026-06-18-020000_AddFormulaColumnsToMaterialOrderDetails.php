<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFormulaColumnsToMaterialOrderDetails extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('material_order_details', [
            'fg_ordered_qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
                'null'       => true,
                'default'    => null,
                'after'      => 'quantity_needed',
            ],
            'bom_per_fg' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
                'null'       => true,
                'default'    => null,
                'after'      => 'fg_ordered_qty',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('material_order_details', ['fg_ordered_qty', 'bom_per_fg']);
    }
}
