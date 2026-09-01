<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePricelistsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'SERIAL', 'unsigned' => true, 'auto_increment' => true],
            'subcon_id' => ['type' => 'INT', 'unsigned' => true],
            'price'         => ['type' => 'NUMERIC', 'constraint' => '12,2'],
            'start_date'    => ['type' => 'DATE'],
            'end_date'      => ['type' => 'DATE', 'null' => true],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('subcon_id', 'subcons', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pricelists');
    }

    public function down()
    {
        $this->forge->dropTable('pricelists');
    }
}
