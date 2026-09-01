<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMainSubconIdToTransactions extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('main_subcon_id', 'transactions')) {
            $this->forge->addColumn('transactions', [
                'main_subcon_id' => [
                    'type'    => 'INTEGER',
                    'null'    => true,
                    'after'   => 'subcon_id',
                ],
            ]);
        }

        // Backfill transaksi lama dengan subcon utama saat ini → PDF lama ikut terkunci
        $this->db->query("
            UPDATE transactions
            SET main_subcon_id = (SELECT id FROM subcons WHERE main = 1 LIMIT 1)
            WHERE main_subcon_id IS NULL
        ");
    }

    public function down()
    {
        if ($this->db->fieldExists('main_subcon_id', 'transactions')) {
            $this->forge->dropColumn('transactions', 'main_subcon_id');
        }
    }
}
