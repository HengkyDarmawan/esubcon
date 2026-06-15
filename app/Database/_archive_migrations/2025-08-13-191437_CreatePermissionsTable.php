<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePermissionsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'null'           => false
            ],
            'menu_id' => [
                'type'       => 'INT',
                'null'       => false,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('menu_id', 'menus', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('permissions');

        $enumValues = "'view','create','edit','delete','export','import','report','approve','reject','process','print','download','upload','share','archive','restore'";
        $this->db->query("ALTER TABLE permissions ADD CONSTRAINT permissions_name_check CHECK (name IN ($enumValues))");
    }

    public function down()
    {
        $this->forge->dropTable('permissions', true);
    }
}
