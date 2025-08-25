<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdatePermissionCheckConstraint extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE permissions DROP CONSTRAINT IF EXISTS permissions_name_check");

        $enumValues = "'view','create','edit','delete','export','import','report','approve','reject','process','print','download','upload','share','archive','restore','manage'";
        $this->db->query("ALTER TABLE permissions ADD CONSTRAINT permissions_name_check CHECK (name IN ($enumValues))");
    }

    public function down()
    {
        $this->db->query("ALTER TABLE permissions DROP CONSTRAINT IF EXISTS permissions_name_check");

        $enumValues = "'view','create','edit','delete','export','import','report','approve','reject','process','print','download','upload','share','archive','restore'";
        $this->db->query("ALTER TABLE permissions ADD CONSTRAINT permissions_name_check CHECK (name IN ($enumValues))");
    }
}
