<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPriceToTransactionServiceDetails extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE transaction_service_details ADD COLUMN IF NOT EXISTS price numeric(15,2) DEFAULT 0');
        $this->db->query('ALTER TABLE transaction_service_details ADD COLUMN IF NOT EXISTS total_price numeric(15,2) DEFAULT 0');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE transaction_service_details DROP COLUMN IF EXISTS price');
        $this->db->query('ALTER TABLE transaction_service_details DROP COLUMN IF EXISTS total_price');
    }
}
