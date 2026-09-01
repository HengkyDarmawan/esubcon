<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterTransactionServiceDetails extends Migration
{
    public function up(): void
    {
        // Rename service_code → product_code, service_name → product_name
        $this->db->query('ALTER TABLE transaction_service_details RENAME COLUMN service_code TO product_code');
        $this->db->query('ALTER TABLE transaction_service_details RENAME COLUMN service_name TO product_name');

        // Drop service_id, add main_product_id + main_product_detail_id
        $this->db->query('ALTER TABLE transaction_service_details DROP COLUMN service_id');
        $this->db->query('ALTER TABLE transaction_service_details ADD COLUMN main_product_id integer');
        $this->db->query('ALTER TABLE transaction_service_details ADD COLUMN main_product_detail_id integer');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE transaction_service_details RENAME COLUMN product_code TO service_code');
        $this->db->query('ALTER TABLE transaction_service_details RENAME COLUMN product_name TO service_name');
        $this->db->query('ALTER TABLE transaction_service_details DROP COLUMN main_product_id');
        $this->db->query('ALTER TABLE transaction_service_details DROP COLUMN main_product_detail_id');
        $this->db->query('ALTER TABLE transaction_service_details ADD COLUMN service_id integer');
    }
}
