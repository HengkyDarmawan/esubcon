<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCompanyFieldsToSubcons extends Migration
{
    public function up()
    {
        $fields = [];
        if (!$this->db->fieldExists('npwp', 'subcons')) {
            $fields['npwp'] = ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'address'];
        }
        if (!$this->db->fieldExists('fax', 'subcons')) {
            $fields['fax'] = ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'phone'];
        }
        if (!$this->db->fieldExists('sk_pengukuhan', 'subcons')) {
            $fields['sk_pengukuhan'] = ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'npwp'];
        }

        if (!empty($fields)) {
            $this->forge->addColumn('subcons', $fields);
        }
    }

    public function down()
    {
        foreach (['npwp', 'fax', 'sk_pengukuhan'] as $col) {
            if ($this->db->fieldExists($col, 'subcons')) {
                $this->forge->dropColumn('subcons', $col);
            }
        }
    }
}
