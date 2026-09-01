<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Riwayat revisi schedule (AUDIT_AND_REFACTOR.md §19, §68, §70, §90).
 *
 * §19 mencantumkan REVISED sebagai salah satu keadaan schedule:
 *
 *   > Used when a released schedule needs correction.
 *   > **Preserve prior version/history.**
 *
 * `ScheduleLifecycle` punya DRAFT, RELEASED, IN_PROGRESS, COMPLETED, dan VOID —
 * tetapi tidak REVISED, karena tidak ada satu pun tempat menyimpan versi
 * sebelumnya. Menambahkan keadaannya tanpa riwayatnya hanya akan menjadi label
 * yang tidak dapat dipertanggungjawabkan: "pernah diubah" tanpa "diubah dari
 * apa".
 *
 * Yang dibekukan bukan hanya angkanya, melainkan **seluruh baris schedule apa
 * adanya** — termasuk BOM dan pricelist yang dirujuknya. Schedule yang sudah
 * dilepas menggerakkan kebutuhan material, reservasi, dan produksi; mengubah
 * qty-nya berarti mengubah dasar dari semua itu, dan tanpa versi lamanya tidak
 * ada cara menjelaskan mengapa angka hulu dan hilir berbeda.
 *
 * **Nomor revisinya sengaja TIDAK disimpan sebagai kolom** pada `transactions`.
 * §70 melarang menduplikasi keadaan yang dapat dihitung dengan aman, dan nomor
 * revisi adalah jumlah baris di sini ditambah satu. Kolom kesekian yang dapat
 * menyimpang dari kenyataan adalah persis masalah yang ditutup pada C-02 dan
 * C-08.
 *
 * Polanya mengikuti dua revisi yang sudah ada di repo ini: revisi BOM (port 20)
 * dan revisi alur QC (port 26.2) — yang lama tidak disunting, ia dibekukan; yang
 * baru berlaku ke depan.
 */
final class CreateScheduleRevisions extends Migration
{
    public function up(): void
    {
        $this->createHeader();
        $this->createDetails();
    }

    private function createHeader(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],

            'transaction_id' => ['type' => 'INT', 'null' => false],

            // Revisi 1 adalah keadaan schedule SEBELUM koreksi pertama.
            // Dengan begitu "Rev 1" selalu berarti bentuk aslinya, dan
            // schedule yang belum pernah dikoreksi tidak punya baris di sini.
            'revision' => ['type' => 'INT', 'null' => false],

            // Potret header apa adanya (§90). Disalin, bukan dirujuk: yang
            // dirujuk dapat berubah, dan potret yang ikut berubah bukan potret.
            'code'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'name_sj'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'date'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'subcon_id'  => ['type' => 'INT', 'null' => true],
            'status_sj'  => ['type' => 'SMALLINT', 'null' => true],

            // §49 memberi aturan yang sama untuk koreksi QC, dan alasannya
            // berlaku persis di sini: koreksi tanpa alasan tidak dapat
            // dibedakan dari salah ketik yang kedua.
            'reason' => ['type' => 'TEXT', 'null' => false],

            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('transaction_revisions', true);

        $this->db->query(
            'ALTER TABLE transaction_revisions ADD CONSTRAINT tr_transaction_id_foreign
             FOREIGN KEY (transaction_id) REFERENCES transactions(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );

        $this->db->query('ALTER TABLE transaction_revisions ADD CONSTRAINT chk_tr_revision CHECK (revision >= 1)');

        // Satu potret per (schedule, revisi). Tanpa ini dua koreksi bersamaan
        // dapat menghasilkan dua "Rev 2" yang berbeda isinya (§72).
        $this->db->query(
            'CREATE UNIQUE INDEX uq_tr_schedule_revision ON transaction_revisions (transaction_id, revision)'
        );
    }

    private function createDetails(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],

            'transaction_revision_id' => ['type' => 'INT', 'null' => false],

            // `transaction_detail_id` disimpan sebagai penunjuk, bukan sebagai
            // sumber isi: baris aslinya boleh berubah atau hilang, dan
            // potretnya tetap terbaca.
            'transaction_detail_id' => ['type' => 'INT', 'null' => true],

            'product_id'   => ['type' => 'INT', 'null' => true],
            'product_code' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'product_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'code'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'qty'          => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'description'  => ['type' => 'TEXT', 'null' => true],

            // §16: BOM dan pricelist yang dipakai ikut dibekukan, karena
            // keduanya menentukan kebutuhan material dan harganya.
            'fix_main_bom_id'              => ['type' => 'INT', 'null' => true],
            'fix_main_pricelist_detail_id' => ['type' => 'INT', 'null' => true],

            'created_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('transaction_revision_details', true);

        $this->db->query(
            'ALTER TABLE transaction_revision_details ADD CONSTRAINT trd_revision_id_foreign
             FOREIGN KEY (transaction_revision_id) REFERENCES transaction_revisions(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );

        $this->db->query(
            'CREATE INDEX idx_trd_revision ON transaction_revision_details (transaction_revision_id)'
        );
    }

    public function down(): void
    {
        $this->forge->dropTable('transaction_revision_details', true);
        $this->forge->dropTable('transaction_revisions', true);
    }
}
