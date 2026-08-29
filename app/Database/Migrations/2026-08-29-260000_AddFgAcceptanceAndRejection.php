<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\FgRejectionDisposition;
use CodeIgniter\Database\Migration;

/**
 * Pemisahan diterima-fisik, diterima-baik, dan ditolak
 * (AUDIT_AND_REFACTOR.md §56, §57, §58, §120, §121).
 *
 * `delivery_product_details` hanya punya dua kuantitas:
 *
 *     qty            yang dikirim subcon
 *     qty_received   yang diterima IRC
 *
 * §57 membutuhkan tiga:
 *
 *     Diterima fisik = 100
 *     Diterima baik  =  95
 *     Ditolak        =   5
 *
 * Tanpa pemisahan itu, seluruh 100 masuk stok FG IRC — persis yang §58 larang:
 * "Jangan diam-diam menambahkan barang tolak ke stok FG IRC normal."
 *
 * Akibat keduanya berantai ke §56: pemenuhan schedule dihitung dari
 * `qty_received`, sehingga barang yang ditolak tetap terhitung memenuhi
 * schedule. §57 menyatakan sebaliknya — yang ditolak TIDAK boleh dihitung
 * sebagai pemenuhan, dan sisa kewajibannya tetap ada.
 *
 * Migration ini menambahkan `qty_accepted` dan `qty_rejected`, lalu membuat
 * tabel disposisi barang tolak (§58). Baris yang ada di-backfill dengan
 * `qty_accepted = qty_received` dan `qty_rejected = 0` — itulah yang memang
 * terjadi selama ini, bukan tebakan: sistem lama tidak pernah menolak apa pun.
 *
 * `qty_received` DIPERTAHANKAN artinya sebagai "diterima fisik" (§146), dan
 * kini berlaku invarian §102: `accepted + rejected <= received`.
 */
final class AddFgAcceptanceAndRejection extends Migration
{
    public function up(): void
    {
        $this->extendDetails();
        $this->createDispositions();
    }

    private function extendDetails(): void
    {
        $this->forge->addColumn('delivery_product_details', [
            // §57: yang benar-benar diterima baik — inilah yang menambah stok
            // IRC dan memenuhi schedule.
            'qty_accepted' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'qty_rejected' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'reject_note'  => ['type' => 'TEXT', 'null' => true],
        ]);

        // Backfill: sistem lama tidak pernah menolak apa pun, jadi seluruh yang
        // diterima memang diterima baik. Ini fakta, bukan asumsi (§89).
        $this->db->query(
            'UPDATE delivery_product_details
                SET qty_accepted = COALESCE(qty_received, 0),
                    qty_rejected = 0
              WHERE qty_accepted IS NULL'
        );

        // §102: barang tidak dapat bertambah di dalam pemeriksaan penerimaan.
        $this->db->query(
            'ALTER TABLE delivery_product_details ADD CONSTRAINT chk_dpd_acceptance
             CHECK ((qty_accepted IS NULL OR qty_accepted >= 0)
                AND (qty_rejected IS NULL OR qty_rejected >= 0)
                AND (qty_accepted IS NULL OR qty_rejected IS NULL
                     OR qty_accepted + qty_rejected <= COALESCE(qty_received, 0)))'
        );
    }

    /**
     * Disposisi barang tolak (§58).
     *
     * Tabel tersendiri, bukan satu kolom pada baris pengiriman, karena satu
     * penolakan dapat diputuskan bertahap: sebagian di-rework, sebagian
     * dimusnahkan. Satu kolom hanya sanggup menyimpan satu keputusan.
     */
    private function createDispositions(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],

            'delivery_product_detail_id' => ['type' => 'INT', 'null' => false],
            'qty'                        => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false],

            'disposition' => [
                'type' => 'VARCHAR', 'constraint' => 30, 'null' => false,
                'default' => FgRejectionDisposition::QUARANTINE->value,
            ],
            'reason' => ['type' => 'TEXT', 'null' => true],

            'decided_by' => ['type' => 'INT', 'null' => true],
            'decided_at' => ['type' => 'TIMESTAMP', 'null' => true],

            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('fg_rejections', true);

        $this->db->query(
            'ALTER TABLE fg_rejections ADD CONSTRAINT fgr_detail_id_foreign
             FOREIGN KEY (delivery_product_detail_id) REFERENCES delivery_product_details(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );

        $dispositions = implode(', ', array_map(
            static fn (string $d): string => "'{$d}'",
            FgRejectionDisposition::values(),
        ));
        $this->db->query("ALTER TABLE fg_rejections ADD CONSTRAINT chk_fgr_disposition CHECK (disposition IN ({$dispositions}))");
        $this->db->query('ALTER TABLE fg_rejections ADD CONSTRAINT chk_fgr_qty CHECK (qty > 0)');

        $this->db->query('CREATE INDEX idx_fgr_detail ON fg_rejections (delivery_product_detail_id)');
        $this->db->query('CREATE INDEX idx_fgr_disposition ON fg_rejections (disposition)');
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_rejections', true);

        $this->db->query('ALTER TABLE delivery_product_details DROP CONSTRAINT IF EXISTS chk_dpd_acceptance');

        foreach (['qty_accepted', 'qty_rejected', 'reject_note'] as $column) {
            if ($this->db->fieldExists($column, 'delivery_product_details')) {
                $this->forge->dropColumn('delivery_product_details', $column);
            }
        }
    }
}
