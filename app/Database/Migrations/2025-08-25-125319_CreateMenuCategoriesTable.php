<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMenuCategoriesTable extends Migration
{
    public function up()
    {
        // menu_categories
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'null'           => false,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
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
        $this->forge->createTable('menu_categories');

        // menu_category_details
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'null'           => false,
            ],
            'menu_category_id' => [
                'type'       => 'INT',
                'null'       => false,
            ],
            'menu_id' => [
                'type'       => 'INT',
                'null'       => false,
            ],
            'order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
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
        $this->forge->addForeignKey('menu_category_id', 'menu_categories', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('menu_id', 'menus', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('menu_category_details');
    }

    public function down()
    {
        $this->forge->dropTable('menu_category_details');
        $this->forge->dropTable('menu_categories');
    }
}
