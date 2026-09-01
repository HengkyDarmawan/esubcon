<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBomsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'   => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'product_id' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'material_id' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'material_quantity' => [
                'type'    => 'INT',
                'default' => 1,
            ],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        $this->forge->addKey('id', true);

        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('material_id', 'materials', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('boms');
    }

    public function down()
    {
        $this->forge->dropTable('boms');
    }
}
