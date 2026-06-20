<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUnitColumnsToDeliveryMaterialDetails extends Migration
{
    public function up(): void
    {
        // unit_id        = base unit (stock unit, referensi main_products.unit_id)
        // unit_display_id = display unit untuk tampilan user (misal "roll", "yard")
        // qty_display    = qty dalam display unit untuk tampilan (qty sendiri selalu dalam base unit)
        $this->forge->addColumn('delivery_material_details', [
            'unit_id' => [
                'type'       => 'INT',
                'null'       => true,
                'default'    => null,
                'after'      => 'qty_received',
            ],
            'unit_display_id' => [
                'type'       => 'INT',
                'null'       => true,
                'default'    => null,
                'after'      => 'unit_id',
            ],
            'qty_display' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,4',
                'null'       => false,
                'default'    => 0,
                'after'      => 'unit_display_id',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('delivery_material_details', ['unit_id', 'unit_display_id', 'qty_display']);
    }
}
