<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\ReturDirection;
use App\Enums\StockCondition;
use CodeIgniter\Database\Migration;

/**
 * Retur sebagai dokumen dua arah dan lintas transaksi
 * (AUDIT_AND_REFACTOR.md §34, §35, §37, §58, §64, §66).
 *
 * Bentuk lamanya tidak dapat menampung kejadian yang sebenarnya:
 *
 *   - `returs.transaction_id` dan `returs.delivery_product_id` masing-masing
 *     TUNGGAL. Satu retur karena itu hanya dapat berasal dari satu transaksi —
 *     padahal barang yang dikembalikan dalam satu pengiriman biasanya berasal
 *     dari beberapa. §64 menyebut persis keadaan ini: kolom tunggal akhirnya
 *     dikosongkan karena sumbernya lebih dari satu.
 *   - `retur_details` tidak punya `transaction_id` sama sekali, sehingga
 *     sekalipun headernya diperbolehkan jamak, barisnya tidak dapat menyebut
 *     berasal dari mana.
 *   - Tidak ada arah. Retur material (subcon -> IRC) dan retur barang jadi
 *     (IRC -> subcon) berperilaku berbeda pada stok, tetapi keduanya disimpan
 *     dengan bentuk yang sama dan dibedakan lewat `retur_type` yang menyebut
 *     ASAL DOKUMEN, bukan arah barangnya.
 *   - Tidak ada `qty_received`. §37 meminta yang bertambah adalah yang DITERIMA,
 *     bukan yang dikirim — tanpa kolomnya, keduanya terpaksa dianggap sama.
 *
 * Bentuk barunya meniru `delivery_products`, yang memang sudah lintas transaksi:
 * transaksi asal ada pada BARIS, bukan pada header.
 *
 * Kedua tabel **kosong (0 baris)** saat migration ini ditulis, sehingga
 * penataannya tidak memindahkan data siapa pun. Kolom lama tetap dihapus secara
 * eksplisit agar tidak ada dua sumber kebenaran untuk hal yang sama.
 */
final class RestructureReturs extends Migration
{
    public function up(): void
    {
        $this->assertEmpty();
        $this->rebuildHeader();
        $this->rebuildDetails();
    }

    /**
     * Menata ulang tabel yang sudah berisi data akan menghilangkan sejarah
     * (§73, §145). Kalau ternyata ada barisnya, migration ini harus berhenti dan
     * dipikirkan ulang sebagai perpindahan data — bukan sebagai penataan.
     */
    private function assertEmpty(): void
    {
        foreach (['returs', 'retur_details'] as $table) {
            $count = (int) $this->db->table($table)->countAllResults();

            if ($count > 0) {
                throw new \RuntimeException(
                    "Tabel {$table} berisi {$count} baris. Migration ini menata ulang strukturnya dan "
                    . 'hanya aman pada tabel kosong; tulis perpindahan datanya lebih dulu (§142).'
                );
            }
        }
    }

    private function rebuildHeader(): void
    {
        // Kolom tunggal yang §64 larang: sumber retur ada di baris, bukan header.
        $this->db->query('ALTER TABLE returs DROP CONSTRAINT IF EXISTS fk_returs_transaction');
        $this->db->query('ALTER TABLE returs DROP CONSTRAINT IF EXISTS fk_returs_delivery');
        $this->forge->dropColumn('returs', ['transaction_id', 'delivery_product_id', 'retur_type']);

        $this->forge->addColumn('returs', [
            'direction' => [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'null'       => false,
                'default'    => ReturDirection::MATERIAL_TO_IRC->value,
            ],

            // Dari siapa ke siapa — dua kolom, karena arah saja tidak cukup:
            // ada lebih dari satu subcon, dan yang mengembalikan belum tentu
            // yang mengerjakan.
            'from_subcon_id' => ['type' => 'INT', 'null' => true],
            'to_subcon_id'   => ['type' => 'INT', 'null' => true],

            'confirmed_by' => ['type' => 'INT', 'null' => true],
            'confirmed_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        $this->db->query(
            'ALTER TABLE returs ADD CONSTRAINT fk_returs_from_subcon
             FOREIGN KEY (from_subcon_id) REFERENCES subcons(id) ON UPDATE CASCADE ON DELETE RESTRICT'
        );
        $this->db->query(
            'ALTER TABLE returs ADD CONSTRAINT fk_returs_to_subcon
             FOREIGN KEY (to_subcon_id) REFERENCES subcons(id) ON UPDATE CASCADE ON DELETE RESTRICT'
        );

        $directions = $this->quoted(ReturDirection::values());
        $this->db->query('ALTER TABLE returs DROP CONSTRAINT IF EXISTS chk_returs_direction');
        $this->db->query("ALTER TABLE returs ADD CONSTRAINT chk_returs_direction CHECK (direction IN ({$directions}))");

        // Status mengikuti `delivery_products`: draft lalu confirm. Dua nama
        // untuk hal yang sama ("approved" dan "confirmed") membuat kode
        // memeriksa keduanya di sebagian tempat dan salah satunya saja di
        // tempat lain — persis cara sebuah dokumen final lolos disunting.
        $this->db->query("ALTER TABLE returs ALTER COLUMN status SET DEFAULT 'draft'");
        $this->db->query('ALTER TABLE returs DROP CONSTRAINT IF EXISTS chk_returs_status');
        $this->db->query("ALTER TABLE returs ADD CONSTRAINT chk_returs_status CHECK (status IN ('draft', 'confirm'))");

        $this->db->query('CREATE INDEX IF NOT EXISTS idx_returs_direction ON returs (direction, status)');
    }

    private function rebuildDetails(): void
    {
        $this->forge->dropColumn('retur_details', ['product_id', 'material_id']);

        $this->forge->addColumn('retur_details', [
            // Inilah yang membuat satu retur dapat memuat barang dari beberapa
            // transaksi sekaligus — sama seperti `delivery_product_details`.
            'transaction_id' => ['type' => 'INT', 'null' => true],

            // Produknya sendiri. Pemiliknya sudah ditentukan `from_subcon_id`
            // dan `to_subcon_id` di header, sehingga tidak perlu — dan tidak
            // boleh — ditebak lagi dari baris stok. Kekeliruan lama justru
            // lahir dari situ: id `main_product_details` dipakai untuk
            // memperbarui tabel `main_products`.
            'main_product_id' => ['type' => 'INT', 'null' => false, 'default' => 0],

            // §37: yang menambah stok penerima adalah yang DITERIMA, bukan yang
            // dikirim. NULL selama belum diperiksa — berbeda dari 0, yang
            // berarti diperiksa dan tidak ada yang diterima.
            'qty_received' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],

            // Kondisi di gudang pengirim dan di gudang penerima dapat berbeda:
            // barang karantina IRC yang dikembalikan menjadi barang yang siap
            // ditangani subcon.
            'condition_out' => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => false, 'default' => StockCondition::GOOD->value],
            'condition_in'  => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => false, 'default' => StockCondition::GOOD->value],

            // Bila retur ini lahir dari keputusan atas barang karantina (§58),
            // asalnya tetap terbaca dari barisnya.
            'fg_rejection_id' => ['type' => 'INT', 'null' => true],
        ]);

        $this->db->query(
            'ALTER TABLE retur_details ADD CONSTRAINT fk_retur_details_transaction
             FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON UPDATE CASCADE ON DELETE SET NULL'
        );
        $this->db->query(
            'ALTER TABLE retur_details ADD CONSTRAINT fk_retur_details_product
             FOREIGN KEY (main_product_id) REFERENCES main_products(id) ON UPDATE CASCADE ON DELETE RESTRICT'
        );
        $this->db->query(
            'ALTER TABLE retur_details ADD CONSTRAINT fk_retur_details_rejection
             FOREIGN KEY (fg_rejection_id) REFERENCES fg_rejections(id) ON UPDATE CASCADE ON DELETE SET NULL'
        );

        $conditions = $this->quoted(StockCondition::values());
        $this->db->query('ALTER TABLE retur_details DROP CONSTRAINT IF EXISTS chk_retur_details_conditions');
        $this->db->query(
            "ALTER TABLE retur_details ADD CONSTRAINT chk_retur_details_conditions
             CHECK (condition_out IN ({$conditions}) AND condition_in IN ({$conditions}))"
        );

        // §102: barang tidak dapat bertambah di dalam pemeriksaan penerimaan.
        // Dijaga database, bukan hanya oleh service — invarian yang hanya
        // dijaga kode akan bocor lewat jalur yang belum terjaga.
        $this->db->query('ALTER TABLE retur_details DROP CONSTRAINT IF EXISTS chk_retur_details_qty');
        $this->db->query(
            'ALTER TABLE retur_details ADD CONSTRAINT chk_retur_details_qty
             CHECK (qty > 0 AND (qty_received IS NULL OR (qty_received >= 0 AND qty_received <= qty)))'
        );

        $this->db->query('CREATE INDEX IF NOT EXISTS idx_retur_details_transaction ON retur_details (transaction_id)');
    }

    /** @param list<string> $values */
    private function quoted(array $values): string
    {
        return implode(', ', array_map(static fn (string $v): string => "'{$v}'", $values));
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS idx_retur_details_transaction');
        $this->db->query('ALTER TABLE retur_details DROP CONSTRAINT IF EXISTS chk_retur_details_qty');
        $this->db->query('ALTER TABLE retur_details DROP CONSTRAINT IF EXISTS chk_retur_details_conditions');
        $this->db->query('ALTER TABLE retur_details DROP CONSTRAINT IF EXISTS fk_retur_details_rejection');
        $this->db->query('ALTER TABLE retur_details DROP CONSTRAINT IF EXISTS fk_retur_details_product');
        $this->db->query('ALTER TABLE retur_details DROP CONSTRAINT IF EXISTS fk_retur_details_transaction');
        $this->forge->dropColumn('retur_details', [
            'transaction_id', 'main_product_id', 'qty_received',
            'condition_out', 'condition_in', 'fg_rejection_id',
        ]);
        $this->forge->addColumn('retur_details', [
            'product_id'  => ['type' => 'INT', 'null' => true],
            'material_id' => ['type' => 'INT', 'null' => true],
        ]);

        $this->db->query('DROP INDEX IF EXISTS idx_returs_direction');
        $this->db->query('ALTER TABLE returs DROP CONSTRAINT IF EXISTS chk_returs_status');
        $this->db->query('ALTER TABLE returs DROP CONSTRAINT IF EXISTS chk_returs_direction');
        $this->db->query('ALTER TABLE returs DROP CONSTRAINT IF EXISTS fk_returs_to_subcon');
        $this->db->query('ALTER TABLE returs DROP CONSTRAINT IF EXISTS fk_returs_from_subcon');
        $this->forge->dropColumn('returs', [
            'direction', 'from_subcon_id', 'to_subcon_id', 'confirmed_by', 'confirmed_at',
        ]);
        $this->forge->addColumn('returs', [
            'transaction_id'      => ['type' => 'INT', 'null' => true],
            'delivery_product_id' => ['type' => 'INT', 'null' => true],
            'retur_type'          => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => false, 'default' => 'transaction'],
        ]);
        $this->db->query("ALTER TABLE returs ALTER COLUMN status SET DEFAULT 'pending'");
    }
}
