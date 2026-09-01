<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema5 extends Migration
{
    public function up()
    {
        // Drop column pricelist_id if exists
        $this->db->query("
            DO $$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM information_schema.columns
                    WHERE table_name = 'services' AND column_name = 'pricelist_id'
                ) THEN
                    ALTER TABLE services DROP COLUMN pricelist_id;
                END IF;
            END $$;
        ");

        // Add column code if not exists
        $this->db->query("
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM information_schema.columns
                    WHERE table_name = 'services' AND column_name = 'code'
                ) THEN
                    ALTER TABLE services ADD COLUMN code VARCHAR(150);
                END IF;
            END $$;
        ");
    }

    public function down()
    {
        // Rollback: hapus kolom code dan tambahkan pricelist_id lagi
        $this->db->query("
            DO $$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM information_schema.columns
                    WHERE table_name = 'services' AND column_name = 'code'
                ) THEN
                    ALTER TABLE services DROP COLUMN code;
                END IF;
            END $$;
        ");

        $this->db->query("
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM information_schema.columns
                    WHERE table_name = 'services' AND column_name = 'pricelist_id'
                ) THEN
                    ALTER TABLE services ADD COLUMN pricelist_id INTEGER;
                END IF;
            END $$;
        ");
    }
}
