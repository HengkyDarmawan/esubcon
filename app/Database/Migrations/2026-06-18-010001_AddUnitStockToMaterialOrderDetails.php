<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUnitStockToMaterialOrderDetails extends Migration
{
    public function up(): void
    {
        // unit_stock = nama base unit stok (misal 'meter') sebagai referensi
        // bahwa quantity_needed dan quantity_ordered tersimpan dalam satuan ini.
        $this->forge->addColumn('material_order_details', [
            'unit_stock' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'default'    => null,
                'after'      => 'unit2',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('material_order_details', 'unit_stock');
    }
}
