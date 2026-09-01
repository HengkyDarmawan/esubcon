<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddColumnsToPricelists extends Migration
{
    public function up()
    {
        $this->forge->addColumn('pricelists', [
            'code_compd' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'berat_bahan_pcs' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'berat',
            ],
            'harga_material_pcs_incld_waste_5' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'bahan_pcs',
            ],
            'harga_proses_pcs' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'harga_material_pcs_incld_waste_5',
            ],
            'harga_check' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'harga_proses_pcs',
            ],
            'harga_pack' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'harga_check',
            ],
            'harga_reject' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'harga_pack',
            ],
            'oh_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'harga_reject',
            ],
            'total_price_per_pcs' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'oh_cost',
            ],
            'grand_total_price_per_pcs' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
                'after'      => 'total_price_per_pcs',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pricelists', [
            'berat_bahan_pcs',
            'harga_material_pcs_incld_waste_5',
            'harga_proses_pcs',
            'harga_check',
            'harga_pack',
            'harga_reject',
            'oh_cost',
            'total_price_per_pcs',
            'grand_total_price_per_pcs',
        ]);
    }
}
