<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSchema11 extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'   => ['type' => 'SERIAL','unsigned' => true,'auto_increment' => true],
            'date_fix' => ['type' => 'date','null' => true],
            'date_use' => ['type' => 'date','null' => true],
            'employee_id' => ['type' => 'INT','unsigned' => true],
            'machine_id' => ['type' => 'INT','unsigned' => true],
            'transaction_id' => ['type' => 'INT','unsigned' => true],
            'product_id' => ['type' => 'INT','unsigned' => true],
            'total_production' => ['type' => 'int','default' => 0],
            'total_ok1' => ['type' => 'int','default' => 0],
            'total_ok2' => ['type' => 'int','default' => 0],
            'total_ok3' => ['type' => 'int','default' => 0],
            'total_ng1' => ['type' => 'int','default' => 0],
            'total_ng2' => ['type' => 'int','default' => 0],
            'total_ng3' => ['type' => 'int','default' => 0],
            'confirm1_by' => ['type' => 'INT','unsigned' => true,'null' => true],
            'confirm2_by' => ['type' => 'INT','unsigned' => true,'null' => true],
            'confirm3_by' => ['type' => 'INT','unsigned' => true,'null' => true],
            'confirm1_at' => ['type' => 'date','null' => true],
            'confirm2_at' => ['type' => 'date','null' => true],
            'confirm3_at' => ['type' => 'date','null' => true],
            'created_by' => ['type' => 'INT','unsigned' => true,'null' => true],
            'updated_by' => ['type' => 'INT','unsigned' => true,'null' => true],
            'created_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'    => ['type' => 'TIMESTAMP', 'null' => true],
            'status'    => ['type' => 'int', 'default' => 0],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('checkups');
    }

    public function down()
    {
        //
    }
}
