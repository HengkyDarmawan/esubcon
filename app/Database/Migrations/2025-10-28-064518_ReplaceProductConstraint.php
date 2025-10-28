<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ReplaceProductConstraint extends Migration
{
    public function up()
    {
        $this->db->query("
            ALTER TABLE IF EXISTS public.delivery_product_details
            DROP CONSTRAINT IF EXISTS delivery_product_details_product_id_foreign;
        ");

        $this->db->query("
            ALTER TABLE IF EXISTS public.delivery_product_details
            ADD CONSTRAINT delivery_product_details_product_id_foreign
            FOREIGN KEY (product_id)
            REFERENCES public.second_products (id)
            ON UPDATE CASCADE
            ON DELETE CASCADE;
        ");
    }

    public function down()
    {
        $this->db->query("
            ALTER TABLE IF EXISTS public.delivery_product_details
            DROP CONSTRAINT IF EXISTS delivery_product_details_product_id_foreign;
        ");

        $this->db->query("
            ALTER TABLE IF EXISTS public.delivery_product_details
            ADD CONSTRAINT delivery_product_details_product_id_foreign
            FOREIGN KEY (product_id)
            REFERENCES public.products (id)
            ON UPDATE CASCADE
            ON DELETE CASCADE;
        ");
    }
}
