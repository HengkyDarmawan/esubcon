<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSoftDeleteToMasterTables extends Migration
{
    private array $tables = ['users', 'roles', 'machines', 'units', 'subcons'];

    public function up()
    {
        foreach ($this->tables as $table) {
            if (!$this->db->fieldExists('deleted_at', $table)) {
                $this->forge->addColumn($table, [
                    'deleted_at' => [
                        'type'       => 'TIMESTAMP',
                        'null'       => true,
                        'default'    => null,
                        'after'      => 'updated_at',
                    ],
                ]);
            }
        }
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            if ($this->db->fieldExists('deleted_at', $table)) {
                $this->forge->dropColumn($table, 'deleted_at');
            }
        }
    }
}
