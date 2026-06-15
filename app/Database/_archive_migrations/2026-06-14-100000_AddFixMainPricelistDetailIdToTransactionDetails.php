<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFixMainPricelistDetailIdToTransactionDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('transaction_details', [
            'fix_main_pricelist_detail_id' => [
                'type'       => 'INT',
                'null'       => true,
                'after'      => 'fix_main_bom_id',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('transaction_details', 'fix_main_pricelist_detail_id');
    }
}
