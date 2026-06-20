<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSoftDeleteToTransactions extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('deleted_at', 'transactions')) {
            $this->forge->addColumn('transactions', [
                'deleted_at' => [
                    'type'    => 'TIMESTAMP',
                    'null'    => true,
                    'default' => null,
                    'after'   => 'updated_at',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('deleted_at', 'transactions')) {
            $this->forge->dropColumn('transactions', 'deleted_at');
        }
    }
}
