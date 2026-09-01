<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Penyimpanan hasil QC per tahap, beserta revisinya
 * (AUDIT_AND_REFACTOR.md §45, §47, §49, §50, §142).
 *
 * Port 10 memindahkan BENTUK alur QC dari kode ke data: berapa tahap, apa
 * namanya, mana yang final. Tetapi ANGKANYA masih tersimpan di kolom tetap:
 *
 *     total_ok1  total_ok2  total_ok3
 *     total_ng1  total_ng2  total_ng3
 *
 * Akibatnya alur yang lebih dari tiga tahap — atau tahap yang tidak punya
 * `legacy_slot` — tidak punya tempat menyimpan hasilnya sama sekali. §45
 * karena itu baru separuh terpenuhi: subcon boleh punya alur berbeda, tetapi
 * hanya selama alurnya tetap muat di tiga kolom.
 *
 * Yang juga belum ada: **§49, revisi QC**. Koreksi hari ini menimpa nilai lama:
 *
 *   > Riwayat QC yang sudah final tidak boleh ditimpa. Simpan Revisi 0,
 *   > Revisi 1. Sistem boleh menandai revisi terakhir sebagai yang berlaku,
 *   > tetapi nilai lama tetap dapat diaudit.
 *
 * Sekali seorang operator memperbaiki hitungan, angka sebelumnya hilang
 * selamanya — padahal justru selisih itu yang perlu dijelaskan.
 *
 * Tabel ini menyimpan satu baris per (checkup, tahap, revisi). Revisi tertinggi
 * adalah yang berlaku; yang lebih rendah tetap ada dan tetap terbaca.
 *
 * §142 dipegang: kolom lama TIDAK dihapus, dan riwayat QC yang ada
 * dipindahkan apa adanya — bukan ditafsirkan ulang.
 */
final class CreateCheckupStages extends Migration
{
    public function up(): void
    {
        $this->createTable();
        $this->backfill();
    }

    private function createTable(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],

            'checkup_id'       => ['type' => 'INT', 'null' => false],
            'workflow_step_id' => ['type' => 'INT', 'null' => true],

            // Disimpan langsung, bukan hanya lewat step, supaya urutan tetap
            // terbaca sekalipun alurnya kelak diubah (§90).
            'sequence'   => ['type' => 'INT', 'null' => false],
            'stage_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],

            // §49: revisi 0 adalah pencatatan pertama.
            'revision' => ['type' => 'INT', 'null' => false, 'default' => 0],

            // §48: ketiganya disimpan, termasuk input — sehingga aritmetikanya
            // dapat diperiksa ulang tanpa menghitung mundur dari tahap lain.
            'input_qty' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'good_qty'  => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false, 'default' => 0],
            'ng_qty'    => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false, 'default' => 0],

            // §41: pemeriksa berasal dari sesi/konfigurasi, bukan isian bebas.
            'employee_id'  => ['type' => 'INT', 'null' => true],
            'confirmed_by' => ['type' => 'INT', 'null' => true],
            'confirmed_at' => ['type' => 'TIMESTAMP', 'null' => true],

            'note' => ['type' => 'TEXT', 'null' => true],

            // §49: alasan koreksi. Revisi tanpa alasan tidak dapat dibedakan
            // dari salah ketik yang kedua.
            'revision_reason' => ['type' => 'TEXT', 'null' => true],

            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('checkup_stages', true);

        $this->db->query(
            'ALTER TABLE checkup_stages ADD CONSTRAINT cs_checkup_id_foreign
             FOREIGN KEY (checkup_id) REFERENCES checkups(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE checkup_stages ADD CONSTRAINT cs_workflow_step_id_foreign
             FOREIGN KEY (workflow_step_id) REFERENCES quality_workflow_steps(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );

        // §102: barang tidak dapat bertambah di dalam pemeriksaan. Dijaga
        // database, bukan hanya oleh service — invarian yang hanya dijaga kode
        // akan bocor lewat jalur yang belum terjaga.
        $this->db->query(
            'ALTER TABLE checkup_stages ADD CONSTRAINT chk_cs_arithmetic
             CHECK (good_qty >= 0 AND ng_qty >= 0 AND revision >= 0 AND sequence >= 1
                AND (input_qty IS NULL OR good_qty + ng_qty <= input_qty))'
        );

        // Satu baris per (checkup, tahap, revisi): revisi menambah baris,
        // tidak menimpa (§49).
        $this->db->query(
            'CREATE UNIQUE INDEX uq_cs_stage_revision ON checkup_stages (checkup_id, sequence, revision)'
        );
        $this->db->query('CREATE INDEX idx_cs_checkup ON checkup_stages (checkup_id, sequence, revision DESC)');
    }

    /**
     * Pindahkan riwayat QC yang ada (§142).
     *
     * Diambil apa adanya dari kolom lama, dipetakan lewat `legacy_slot` yang
     * di-seed port 10 — bukan lewat urutan yang ditebak. Tahap yang belum
     * terisi (`confirmed_at` kosong dan angkanya nol) dilewati: mencatatnya
     * berarti mengklaim pemeriksaan yang belum terjadi.
     *
     * `input_qty` diturunkan sesuai §48: tahap pertama menerima jumlah
     * produksi, tahap berikutnya menerima good tahap sebelumnya.
     */
    private function backfill(): void
    {
        $slots = [
            1 => ['good' => 'total_ok1', 'ng' => 'total_ng1', 'emp' => 'employee_id',  'by' => 'confirm1_by', 'at' => 'confirm1_at', 'note' => 'note1'],
            2 => ['good' => 'total_ok2', 'ng' => 'total_ng2', 'emp' => 'employee_id2', 'by' => 'confirm2_by', 'at' => 'confirm2_at', 'note' => 'note2'],
            3 => ['good' => 'total_ok3', 'ng' => 'total_ng3', 'emp' => 'employee_id3', 'by' => 'confirm3_by', 'at' => 'confirm3_at', 'note' => 'note3'],
        ];

        $checkups = $this->db->table('checkups c')
            ->select('c.*, t.subcon_id')
            ->join('transactions t', 't.id = c.transaction_id', 'left')
            ->orderBy('c.id', 'ASC')
            ->get()->getResultArray();

        $inserted = 0;

        foreach ($checkups as $checkup) {
            $steps = $this->stepsFor($checkup['subcon_id'] === null ? null : (int) $checkup['subcon_id']);
            $input = (string) ($checkup['total_production'] ?? 0);

            foreach ($steps as $step) {
                $slot = $step['legacy_slot'] === null ? null : (int) $step['legacy_slot'];

                if ($slot === null || ! isset($slots[$slot])) {
                    continue;
                }

                $columns = $slots[$slot];
                $good    = (string) ($checkup[$columns['good']] ?? 0);
                $ng      = (string) ($checkup[$columns['ng']] ?? 0);

                // Tahap yang belum diperiksa tidak dicatat sebagai sudah.
                if ($checkup[$columns['at']] === null && (float) $good === 0.0 && (float) $ng === 0.0) {
                    continue;
                }

                $this->db->table('checkup_stages')->insert([
                    'checkup_id'       => (int) $checkup['id'],
                    'workflow_step_id' => (int) $step['id'],
                    'sequence'         => (int) $step['sequence'],
                    'stage_name'       => $step['stage_name'],
                    'revision'         => 0,
                    'input_qty'        => $input,
                    'good_qty'         => $good,
                    'ng_qty'           => $ng,
                    'employee_id'      => $checkup[$columns['emp']] ?? null,
                    'confirmed_by'     => $checkup[$columns['by']] ?? null,
                    'confirmed_at'     => $checkup[$columns['at']] ?? null,
                    'note'             => $checkup[$columns['note']] ?? null,
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);
                $inserted++;

                // §48: tahap berikutnya menerima good tahap ini.
                $input = $good;
            }
        }

        log_message('info', "[QC] {$inserted} baris tahap QC dipindahkan dari kolom lama.");
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function stepsFor(?int $subconId): array
    {
        $builder = $this->db->table('quality_workflow_steps s')
            ->select('s.id, s.sequence, s.stage_name, s.legacy_slot')
            ->join('quality_workflows w', 'w.id = s.quality_workflow_id')
            ->where('w.status', 'active');

        $builder = $subconId === null
            ? $builder->where('w.subcon_id', null)
            : $builder->where('w.subcon_id', $subconId);

        $rows = $builder->orderBy('s.sequence', 'ASC')->get()->getResultArray();

        if ($rows !== [] || $subconId === null) {
            return $rows;
        }

        // Subcon tanpa alur sendiri memakai alur bawaan — sama seperti
        // `QualityControlService::stepsFor()`.
        return $this->stepsFor(null);
    }

    public function down(): void
    {
        $this->forge->dropTable('checkup_stages', true);
    }
}
