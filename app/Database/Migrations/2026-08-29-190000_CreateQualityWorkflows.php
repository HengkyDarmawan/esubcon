<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tahapan QC yang dapat dikonfigurasi per subcon
 * (AUDIT_AND_REFACTOR.md §45, §47, §48, §50, §142).
 *
 * Jumlah tahapan QC saat ini **dipahat ke dalam kolom**:
 *
 *     total_ok1  total_ok2  total_ok3
 *     total_ng1  total_ng2  total_ng3
 *     confirm1_* confirm2_* confirm3_*
 *     note1      note2      note3
 *     employee_id employee_id2 employee_id3
 *
 * Tepat tiga, tidak lebih dan tidak kurang, untuk semua subcon. §45 justru
 * menyatakan sebaliknya: tahapan QC berbeda-beda per subcontract — ada yang
 * hanya "Initial Checkup + Final QC", ada yang lebih dari tiga. Menambah atau
 * mengurangi satu tahap hari ini berarti menambah kolom dan menyunting setiap
 * query yang menyebutnya.
 *
 * Migration ini memindahkan bentuk itu dari KODE ke DATA, secara aditif:
 *
 *   - `quality_workflows`       satu alur QC milik satu subcon, berversi
 *   - `quality_workflow_steps`  tahapannya, berurutan, dengan penanda tahap akhir
 *   - `ng_reasons`              alasan NG yang dinamis (§50)
 *
 * Alur tiga tahap yang berlaku hari ini **di-seed sebagai data** untuk setiap
 * subcon, lengkap dengan `legacy_slot` yang memetakannya ke kolom lama. Jadi
 * tidak ada perilaku yang berubah: yang berubah hanyalah bahwa bentuk itu kini
 * dapat dibaca, dan kelak dapat diubah tanpa menyentuh skema.
 *
 * §142 juga dipegang: riwayat QC yang ada TIDAK disentuh sama sekali.
 *
 * `ng_checkups` dilengkapi `qty` dan rujukan tahap — §50 meminta satu tahap
 * dapat mencatat beberapa alasan NG **beserta jumlahnya**, dan sampai sekarang
 * tabel itu tidak punya kolom jumlah sama sekali, juga tidak tahu NG-nya
 * terjadi di tahap mana.
 */
final class CreateQualityWorkflows extends Migration
{
    public function up(): void
    {
        $this->createWorkflows();
        $this->createSteps();
        $this->createNgReasons();
        $this->extendNgCheckups();
        $this->seedDefaultWorkflows();
    }

    private function createWorkflows(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],
            // NULL berarti alur bawaan yang dipakai subcon tanpa alur sendiri.
            'subcon_id'      => ['type' => 'INT', 'null' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false],
            'revision'       => ['type' => 'INT', 'null' => false, 'default' => 1],
            'effective_from' => ['type' => 'DATE', 'null' => true],
            'effective_to'   => ['type' => 'DATE', 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => 'active'],
            'created_by'     => ['type' => 'INT', 'null' => true],
            'created_at'     => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'     => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('quality_workflows', true);

        $this->db->query(
            'ALTER TABLE quality_workflows ADD CONSTRAINT qw_subcon_id_foreign
             FOREIGN KEY (subcon_id) REFERENCES subcons(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            "ALTER TABLE quality_workflows ADD CONSTRAINT chk_qw_status
             CHECK (status IN ('active', 'inactive'))"
        );
        $this->db->query('ALTER TABLE quality_workflows ADD CONSTRAINT chk_qw_revision CHECK (revision >= 1)');

        // Satu alur aktif per subcon pada satu waktu — indeks parsial, karena
        // alur yang sudah tidak aktif boleh berjumlah berapa pun (§16).
        $this->db->query(
            "CREATE UNIQUE INDEX uq_qw_active_per_subcon
             ON quality_workflows (COALESCE(subcon_id, 0))
             WHERE status = 'active'"
        );
    }

    private function createSteps(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],
            'quality_workflow_id' => ['type' => 'INT', 'null' => false],
            'sequence'            => ['type' => 'INT', 'null' => false],
            'stage_name'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false],
            'is_final'            => ['type' => 'BOOLEAN', 'null' => false, 'default' => false],

            // Jembatan ke kolom lama (`total_ok1`, `total_ok2`, ...). Diisi
            // hanya untuk alur bawaan hasil seed; alur baru tidak memilikinya
            // dan karena itu tidak dapat ditulis ke kolom lama (§146).
            'legacy_slot' => ['type' => 'INT', 'null' => true],

            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('quality_workflow_steps', true);

        $this->db->query(
            'ALTER TABLE quality_workflow_steps ADD CONSTRAINT qws_workflow_id_foreign
             FOREIGN KEY (quality_workflow_id) REFERENCES quality_workflows(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
        $this->db->query('ALTER TABLE quality_workflow_steps ADD CONSTRAINT chk_qws_sequence CHECK (sequence >= 1)');
        $this->db->query(
            'ALTER TABLE quality_workflow_steps ADD CONSTRAINT chk_qws_legacy_slot
             CHECK (legacy_slot IS NULL OR legacy_slot BETWEEN 1 AND 3)'
        );
        $this->db->query(
            'CREATE UNIQUE INDEX uq_qws_sequence ON quality_workflow_steps (quality_workflow_id, sequence)'
        );
        // Tepat satu tahap akhir per alur — tanpa ini, "kapan FG boleh dibuat"
        // (§51, §102) menjadi pertanyaan tanpa jawaban tunggal.
        $this->db->query(
            'CREATE UNIQUE INDEX uq_qws_one_final ON quality_workflow_steps (quality_workflow_id) WHERE is_final'
        );
    }

    private function createNgReasons(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],
            // NULL berarti berlaku untuk semua subcon (§50).
            'subcon_id'  => ['type' => 'INT', 'null' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => false],
            'is_active'  => ['type' => 'BOOLEAN', 'null' => false, 'default' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('ng_reasons', true);

        $this->db->query(
            'ALTER TABLE ng_reasons ADD CONSTRAINT nr_subcon_id_foreign
             FOREIGN KEY (subcon_id) REFERENCES subcons(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );

        // Pindahkan alasan NG yang sudah ada; `master_checkups` dibiarkan utuh
        // supaya layar dan riwayat yang membacanya tidak rusak (§146).
        $this->db->query(
            "INSERT INTO ng_reasons (subcon_id, name, is_active, created_at, updated_at)
             SELECT NULL, name, true, NOW(), NOW() FROM master_checkups"
        );
    }

    private function extendNgCheckups(): void
    {
        $this->forge->addColumn('ng_checkups', [
            // §50: satu tahap dapat mencatat beberapa alasan NG BESERTA jumlahnya.
            'qty' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            // NG milik tahap yang mana — tanpa ini analisis NG per tahap (§93)
            // tidak mungkin dilakukan.
            'workflow_step_id' => ['type' => 'INT', 'null' => true],
            'ng_reason_id'     => ['type' => 'INT', 'null' => true],
        ]);

        $this->db->query(
            'ALTER TABLE ng_checkups ADD CONSTRAINT ngc_workflow_step_id_foreign
             FOREIGN KEY (workflow_step_id) REFERENCES quality_workflow_steps(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE ng_checkups ADD CONSTRAINT ngc_ng_reason_id_foreign
             FOREIGN KEY (ng_reason_id) REFERENCES ng_reasons(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE ng_checkups ADD CONSTRAINT chk_ngc_qty_nonneg CHECK (qty IS NULL OR qty >= 0)'
        );
    }

    /**
     * Seed alur tiga tahap yang berlaku hari ini, sebagai data.
     *
     * Dibuat satu alur bawaan (`subcon_id IS NULL`) dan satu alur per subcon,
     * sehingga setiap subcon sudah dapat mengubah alurnya sendiri tanpa
     * memengaruhi yang lain — tanpa ada perilaku yang berubah hari ini.
     */
    private function seedDefaultWorkflows(): void
    {
        $steps = [
            ['sequence' => 1, 'stage_name' => 'Initial Checkup', 'is_final' => 'false', 'legacy_slot' => 1],
            ['sequence' => 2, 'stage_name' => 'QC Stage 2',      'is_final' => 'false', 'legacy_slot' => 2],
            ['sequence' => 3, 'stage_name' => 'Final QC',        'is_final' => 'true',  'legacy_slot' => 3],
        ];

        $subconIds = array_column($this->db->table('subcons')->select('id')->get()->getResultArray(), 'id');
        $targets   = array_merge([null], $subconIds);

        foreach ($targets as $subconId) {
            $this->db->table('quality_workflows')->insert([
                'subcon_id'      => $subconId,
                'name'           => $subconId === null ? 'Alur QC Bawaan' : 'Alur QC Standar',
                'revision'       => 1,
                'effective_from' => date('Y-m-d'),
                'status'         => 'active',
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            $workflowId = (int) $this->db->insertID();

            foreach ($steps as $step) {
                $this->db->query(
                    'INSERT INTO quality_workflow_steps
                         (quality_workflow_id, sequence, stage_name, is_final, legacy_slot, created_at, updated_at)
                     VALUES (?, ?, ?, ' . $step['is_final'] . ', ?, NOW(), NOW())',
                    [$workflowId, $step['sequence'], $step['stage_name'], $step['legacy_slot']],
                );
            }
        }

        log_message('info', '[QC] Alur QC bawaan tiga tahap di-seed untuk ' . (count($targets)) . ' target.');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE ng_checkups DROP CONSTRAINT IF EXISTS chk_ngc_qty_nonneg');
        $this->db->query('ALTER TABLE ng_checkups DROP CONSTRAINT IF EXISTS ngc_ng_reason_id_foreign');
        $this->db->query('ALTER TABLE ng_checkups DROP CONSTRAINT IF EXISTS ngc_workflow_step_id_foreign');

        foreach (['qty', 'workflow_step_id', 'ng_reason_id'] as $column) {
            if ($this->db->fieldExists($column, 'ng_checkups')) {
                $this->forge->dropColumn('ng_checkups', $column);
            }
        }

        $this->forge->dropTable('ng_reasons', true);
        $this->forge->dropTable('quality_workflow_steps', true);
        $this->forge->dropTable('quality_workflows', true);
    }
}
