<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Versi BOM dan snapshot kebutuhan pada schedule
 * (AUDIT_AND_REFACTOR.md §15, §16, §68, §90).
 *
 * Sebagian §16 sudah terpenuhi: `transaction_details.fix_main_bom_id` menyimpan
 * BOM mana yang dipakai, dan perhitungan ulang memang membacanya
 * (`Transactions::getWithDetails()` menjoin `main_boms.id = fix_main_bom_id`).
 * Jadi schedule lama tidak akan melompat ke BOM lain.
 *
 * Yang belum: **isi BOM itu sendiri masih dapat disunting**. Ketiga BOM yang
 * ada sudah dipakai 9 baris schedule, dan `MainBomDetail::update()` tidak punya
 * satu pun penjagaan. Mengubah `quantity` sebuah komponen hari ini akan
 * mengubah kebutuhan material schedule yang sudah lama berjalan — persis yang
 * §68 larang: "Perubahan master tidak boleh mengubah transaksi historis secara
 * retroaktif."
 *
 * Menyematkan id header saja tidak cukup, karena yang menentukan hasil adalah
 * ANGKANYA, bukan barisnya.
 *
 * Dua hal ditambahkan:
 *
 * 1. **`revision`** pada `main_boms` (§15, §16), sehingga BOM v1 dan v2 untuk
 *    produk+subcon yang sama dapat dibedakan — bukan saling menimpa.
 *
 * 2. **`transaction_detail_bom_snapshots`**, yang menyimpan angka BOM APA
 *    ADANYA saat schedule memakainya. Inilah yang membuat perhitungan lama
 *    benar-benar dapat direproduksi (§16, §90) — tidak peduli apa yang terjadi
 *    pada masternya kemudian.
 *
 * Snapshot untuk schedule yang sudah ada ikut diisi dari BOM yang dirujuknya.
 * Itu bukan tebakan: `fix_main_bom_id` memang menunjuk BOM itu, dan isinya
 * belum pernah berubah sejak dipakai — belum ada mekanisme yang mengubahnya.
 */
final class AddBomRevisionAndSnapshot extends Migration
{
    public function up(): void
    {
        $this->addRevision();
        $this->createSnapshots();
        $this->backfillSnapshots();
    }

    private function addRevision(): void
    {
        if (! $this->db->fieldExists('revision', 'main_boms')) {
            $this->forge->addColumn('main_boms', [
                'revision' => ['type' => 'INT', 'null' => false, 'default' => 1],
            ]);

            $this->db->query('ALTER TABLE main_boms ADD CONSTRAINT chk_mb_revision CHECK (revision >= 1)');
        }

        // §15: BOM dibedakan oleh FG + Subcon + Revisi. Indeks ini yang membuat
        // revisi baru menjadi BARIS BARU, bukan menimpa yang lama.
        $this->db->query(
            'CREATE UNIQUE INDEX IF NOT EXISTS uq_mb_product_subcon_revision
             ON main_boms (main_product_id, COALESCE(subcon_id, 0), revision)'
        );
    }

    /**
     * Snapshot komponen BOM pada saat schedule memakainya (§16, §90).
     *
     * Tabel tersendiri, bukan kolom JSON pada `transaction_details`, karena
     * kebutuhan material perlu dapat dijumlahkan dan dibandingkan per material —
     * hal yang menjadi mahal bila tersimpan sebagai teks.
     */
    private function createSnapshots(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],

            'transaction_detail_id' => ['type' => 'INT', 'null' => false],
            'main_bom_id'           => ['type' => 'INT', 'null' => true],
            'bom_revision'          => ['type' => 'INT', 'null' => true],

            // Komponen material dan kebutuhannya per satu FG.
            'main_product_id' => ['type' => 'INT', 'null' => false],
            'quantity'        => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false],
            'unit_id'         => ['type' => 'INT', 'null' => true],

            // §90: nama dan kode ikut disnapshot, supaya dokumen lama tetap
            // terbaca sekalipun master produknya kelak diganti namanya.
            'material_code' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'material_name' => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],

            'captured_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('transaction_detail_bom_snapshots', true);

        $this->db->query(
            'ALTER TABLE transaction_detail_bom_snapshots ADD CONSTRAINT tdbs_detail_id_foreign
             FOREIGN KEY (transaction_detail_id) REFERENCES transaction_details(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE transaction_detail_bom_snapshots ADD CONSTRAINT tdbs_qty_nonneg CHECK (quantity >= 0)'
        );

        // Satu material satu baris per schedule detail — dua baris untuk
        // material yang sama membuat "berapa kebutuhannya" punya dua jawaban.
        $this->db->query(
            'CREATE UNIQUE INDEX uq_tdbs_material
             ON transaction_detail_bom_snapshots (transaction_detail_id, main_product_id)'
        );
        $this->db->query(
            'CREATE INDEX idx_tdbs_bom ON transaction_detail_bom_snapshots (main_bom_id)'
        );
    }

    /**
     * Isi snapshot untuk schedule yang sudah ada.
     *
     * Diambil dari BOM yang memang dirujuk `fix_main_bom_id`. Ini bukan
     * rekonstruksi karangan: rujukannya eksplisit, dan belum ada mekanisme
     * apa pun yang mengubah isi BOM sejak dipakai (§89).
     */
    private function backfillSnapshots(): void
    {
        $this->db->query(
            "INSERT INTO transaction_detail_bom_snapshots
                 (transaction_detail_id, main_bom_id, bom_revision, main_product_id,
                  quantity, unit_id, material_code, material_name, captured_at)
             SELECT td.id,
                    mb.id,
                    mb.revision,
                    mbd.main_product_id,
                    mbd.quantity,
                    mbd.unit_id,
                    mp.code,
                    mp.name,
                    NOW()
               FROM transaction_details td
               JOIN main_boms mb ON mb.id = td.fix_main_bom_id
               JOIN main_bom_details mbd ON mbd.main_bom_id = mb.id
               LEFT JOIN main_products mp ON mp.id = mbd.main_product_id
              WHERE td.fix_main_bom_id IS NOT NULL
             ON CONFLICT DO NOTHING"
        );

        $count = (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM transaction_detail_bom_snapshots'
        )->getRowArray()['c'];

        log_message('info', "[BOM] {$count} baris snapshot kebutuhan dibuat dari BOM yang dirujuk schedule.");
    }

    public function down(): void
    {
        $this->forge->dropTable('transaction_detail_bom_snapshots', true);

        $this->db->query('DROP INDEX IF EXISTS uq_mb_product_subcon_revision');
        $this->db->query('ALTER TABLE main_boms DROP CONSTRAINT IF EXISTS chk_mb_revision');

        if ($this->db->fieldExists('revision', 'main_boms')) {
            $this->forge->dropColumn('main_boms', 'revision');
        }
    }
}
