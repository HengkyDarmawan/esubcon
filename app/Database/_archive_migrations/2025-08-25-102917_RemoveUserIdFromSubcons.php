<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RemoveUserIdFromSubcons extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE subcons DROP CONSTRAINT IF EXISTS subcons_user_id_foreign;');

        $this->forge->dropColumn('subcons', 'user_id');
    }

    public function down()
    {
        $this->forge->addColumn('subcons', [
            'user_id' => [
                'type'       => 'INT',
                'null'       => true,
                'unsigned'   => true,
            ],
        ]);

        $this->db->query('ALTER TABLE subcons ADD CONSTRAINT subcons_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;');
    }
}
