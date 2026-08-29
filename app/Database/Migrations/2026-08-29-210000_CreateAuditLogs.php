<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Jejak audit yang dapat menjawab "siapa mengubah dokumen INI"
 * (AUDIT_AND_REFACTOR.md §69, §125).
 *
 * Jejak yang ada sekarang, `log_histories`, hanya menyimpan tiga hal:
 *
 *     user_id | action | table
 *
 * Sebanyak 1.447 baris, dan tidak satu pun dapat menjawab pertanyaan yang
 * paling sering diajukan saat ada selisih:
 *
 *     "Siapa mengubah surat jalan DLVMT000004, dan dari berapa menjadi berapa?"
 *
 * Yang tercatat hanyalah `CREATE | Delivery material` — tanpa dokumen mana,
 * tanpa nilai sebelum dan sesudah, tanpa alasan. §69 meminta semuanya, dan
 * menyebut secara khusus perubahan yang paling perlu diaudit: harga, MOQ,
 * qty yang disetujui, satuan, selisih penerimaan, revisi QC, penyesuaian stok,
 * revisi dokumen, void, dan perubahan hak akses.
 *
 * `before_data`/`after_data` bertipe JSONB sesuai anjuran §69, sehingga bentuk
 * dokumen yang berbeda-beda tidak memaksa penambahan kolom.
 *
 * `log_histories` TIDAK diganggu (§146): 1.447 baris riwayatnya tetap utuh, dan
 * layar yang membacanya tetap berjalan.
 */
final class CreateAuditLogs extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGSERIAL'],

            'user_id'   => ['type' => 'INT', 'null' => true],
            // §69: perubahan juga perlu diketahui MILIK PERUSAHAAN MANA.
            'subcon_id' => ['type' => 'INT', 'null' => true],

            'action'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => false],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => false],
            // Inilah yang paling menentukan: DOKUMEN MANA.
            'entity_id'     => ['type' => 'INT', 'null' => true],
            'document_code' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],

            'before_data'    => ['type' => 'JSONB', 'null' => true],
            'after_data'     => ['type' => 'JSONB', 'null' => true],
            // Ringkasan kolom yang benar-benar berubah — supaya membacanya tidak
            // perlu membandingkan dua dokumen JSON secara manual.
            'changed_fields' => ['type' => 'JSONB', 'null' => true],

            'reason' => ['type' => 'TEXT', 'null' => true],

            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'TEXT', 'null' => true],

            // Append-only: jejak audit yang dapat disunting bukan jejak audit.
            'created_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('audit_logs', true);

        // §86: indeks mengikuti pertanyaan yang nyata — riwayat satu dokumen,
        // aktivitas satu pengguna, dan rentang waktu.
        $this->db->query('CREATE INDEX idx_al_entity ON audit_logs (entity_type, entity_id, id DESC)');
        $this->db->query('CREATE INDEX idx_al_user ON audit_logs (user_id, created_at DESC)');
        $this->db->query('CREATE INDEX idx_al_created_at ON audit_logs (created_at DESC)');
        $this->db->query('CREATE INDEX idx_al_action ON audit_logs (action)');
        $this->db->query('CREATE INDEX idx_al_document_code ON audit_logs (document_code)');
    }

    public function down(): void
    {
        $this->forge->dropTable('audit_logs', true);
    }
}
