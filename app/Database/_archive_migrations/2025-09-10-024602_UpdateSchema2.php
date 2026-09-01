<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema2 extends Migration
{
    public function up()
    {
        $this->forge->dropColumn('pricelists', 'name');
        $this->forge->addColumn('pricelists', [
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'subcon_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
        ]);

        $this->forge->addColumn('products', [
            'created_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
        ]);

        $this->forge->addColumn('services', [
            'created_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
        ]);

        $this->forge->addColumn('subcons', [
            'created_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'unsigned' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pricelists', 'code');
        $this->forge->dropColumn('pricelists', 'subcon_id');
    }
}
