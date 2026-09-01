<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class FixMainPricelistServiceDetailsForeignKey extends Migration
{
    public function up()
    {
        // Drop wrong FK pointing to main_pricelists
        $this->db->query('ALTER TABLE main_pricelist_service_details DROP CONSTRAINT IF EXISTS main_pricelist_service_details_main_pricelist_id_foreign');

        // Add correct FK pointing to main_pricelist_services
        $this->db->query('ALTER TABLE main_pricelist_service_details ADD CONSTRAINT main_pricelist_service_details_main_pricelist_id_foreign FOREIGN KEY (main_pricelist_id) REFERENCES main_pricelist_services(id) ON UPDATE CASCADE ON DELETE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE main_pricelist_service_details DROP CONSTRAINT IF EXISTS main_pricelist_service_details_main_pricelist_id_foreign');

        $this->db->query('ALTER TABLE main_pricelist_service_details ADD CONSTRAINT main_pricelist_service_details_main_pricelist_id_foreign FOREIGN KEY (main_pricelist_id) REFERENCES main_pricelists(id) ON UPDATE CASCADE ON DELETE CASCADE');
    }
}
