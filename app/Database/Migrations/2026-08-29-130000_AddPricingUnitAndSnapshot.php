<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Satuan harga dan snapshot komersial
 * (AUDIT_AND_REFACTOR.md §11, §12, §14, §17, §82 — temuan audit C-01).
 *
 * Tidak satu pun tabel harga menyimpan SATUAN dari harganya. Akibatnya nilai
 * transaksi dihitung dengan mengalikan kuantitas transaksi langsung dengan
 * harga:
 *
 *     total_price = quantity_ordered * unit_price
 *
 * Padahal §12 mensyaratkan kuantitas dikonversi lebih dulu ke satuan harga:
 *
 *     pricing_qty = convert(transaction_qty, transaction_unit -> pricing_unit)
 *     subtotal    = pricing_qty x unit_price
 *
 * Contoh kanonik §130: memesan 500 GRAM dengan harga Rp20.000/KG menghasilkan
 * Rp10.000.000, bukan Rp10.000 — meleset seribu kali, pada angka yang dipakai
 * untuk settlement (§27).
 *
 * Migration ini juga memperbaiki tipe kolom uang. `main_pricelist_details`
 * menyimpan seluruh komponen harga sebagai INTEGER dan `compound_price` sebagai
 * VARCHAR, sehingga harga pecahan terpotong diam-diam (§13).
 */
final class AddPricingUnitAndSnapshot extends Migration
{
    /** Kolom uang di `main_pricelist_details` yang masih INTEGER. */
    private const MONEY_COLUMNS = [
        'harga_material',
        'harga_proses',
        'harga_check',
        'harga_pack',
        'harga_reject',
        'harga_oh_cost',
        'total_price',
        'grand_total_price',
    ];

    public function up(): void
    {
        // ------------------------------------------- main_pricelist_details
        // Struktur harga yang aktif dipakai alur transaksi.
        $this->forge->addColumn('main_pricelist_details', [
            // §11: satuan yang dipakai oleh harga. Tanpa ini subtotal tidak
            // dapat dihitung dengan benar.
            'pricing_unit_id' => ['type' => 'INT', 'null' => true],
            // §137: `berat_bahan` adalah besaran berat tanpa satuan. Rumus
            // biaya material membaginya dengan 1000 secara hardcode, yang
            // diam-diam mengasumsikan gram dan harga per kilogram.
            'berat_unit_id' => ['type' => 'INT', 'null' => true],
            'revision'      => ['type' => 'INT', 'null' => false, 'default' => 1],
        ]);

        foreach (['pricing_unit_id', 'berat_unit_id'] as $column) {
            $this->db->query(
                "ALTER TABLE main_pricelist_details ADD CONSTRAINT mpd_{$column}_foreign
                 FOREIGN KEY ({$column}) REFERENCES units(id)
                 ON DELETE RESTRICT ON UPDATE CASCADE"
            );
        }

        // §13: uang dan berat tidak boleh bertipe INTEGER.
        foreach (self::MONEY_COLUMNS as $column) {
            $this->db->query("ALTER TABLE main_pricelist_details ALTER COLUMN {$column} TYPE NUMERIC(15,2)");
        }
        $this->db->query('ALTER TABLE main_pricelist_details ALTER COLUMN berat_bahan TYPE NUMERIC(20,6)');

        // `compound_price` bertipe VARCHAR. Dikonversi dengan membuang pemisah
        // ribuan agar nilai yang sudah ada tidak hilang.
        $this->db->query(
            "ALTER TABLE main_pricelist_details
             ALTER COLUMN compound_price TYPE NUMERIC(15,2)
             USING NULLIF(regexp_replace(COALESCE(compound_price, ''), '[^0-9.-]', '', 'g'), '')::numeric"
        );

        $this->db->query(
            'ALTER TABLE main_pricelist_details ADD CONSTRAINT chk_mpd_money_nonneg
             CHECK (' . implode(' AND ', array_map(
                 static fn (string $c): string => "({$c} IS NULL OR {$c} >= 0)",
                 array_merge(self::MONEY_COLUMNS, ['compound_price', 'berat_bahan']),
             )) . ')'
        );
        $this->db->query(
            'ALTER TABLE main_pricelist_details ADD CONSTRAINT chk_mpd_revision_positive CHECK (revision >= 1)'
        );

        // -------------------------------------------------- pricelists (lama)
        // Masih memuat 13 baris dan dibaca beberapa layar, jadi ikut dilengkapi.
        if (! $this->db->fieldExists('pricing_unit_id', 'pricelists')) {
            $this->forge->addColumn('pricelists', [
                'pricing_unit_id' => ['type' => 'INT', 'null' => true],
                'berat_unit_id'   => ['type' => 'INT', 'null' => true],
            ]);

            foreach (['pricing_unit_id', 'berat_unit_id'] as $column) {
                $this->db->query(
                    "ALTER TABLE pricelists ADD CONSTRAINT pricelists_{$column}_foreign
                     FOREIGN KEY ({$column}) REFERENCES units(id)
                     ON DELETE RESTRICT ON UPDATE CASCADE"
                );
            }
        }

        // ------------------------------------------ material_order_details
        // §14 dan §82: dokumen final harus dapat dihitung ulang tanpa menyentuh
        // master, sehingga nilainya tidak berubah ketika master diperbarui.
        $this->forge->addColumn('material_order_details', [
            'transaction_unit_id'        => ['type' => 'INT', 'null' => true],
            'base_qty'                   => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'base_unit_id'               => ['type' => 'INT', 'null' => true],
            'conversion_factor_snapshot' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'pricing_qty'                => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'pricing_unit_id'            => ['type' => 'INT', 'null' => true],
            'unit_price_snapshot'        => ['type' => 'NUMERIC', 'constraint' => '15,2', 'null' => true],
            'priced_on'                  => ['type' => 'DATE', 'null' => true],
        ]);

        foreach (['transaction_unit_id', 'base_unit_id', 'pricing_unit_id'] as $column) {
            $this->db->query(
                "ALTER TABLE material_order_details ADD CONSTRAINT mod_{$column}_foreign
                 FOREIGN KEY ({$column}) REFERENCES units(id)
                 ON DELETE RESTRICT ON UPDATE CASCADE"
            );
        }

        $this->db->query(
            'ALTER TABLE material_order_details ADD CONSTRAINT chk_mod_snapshot_nonneg
             CHECK ((base_qty IS NULL OR base_qty >= 0)
                AND (pricing_qty IS NULL OR pricing_qty >= 0)
                AND (unit_price_snapshot IS NULL OR unit_price_snapshot >= 0)
                AND (conversion_factor_snapshot IS NULL OR conversion_factor_snapshot > 0))'
        );
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE material_order_details DROP CONSTRAINT IF EXISTS chk_mod_snapshot_nonneg');
        foreach (['transaction_unit_id', 'base_unit_id', 'pricing_unit_id'] as $column) {
            $this->db->query("ALTER TABLE material_order_details DROP CONSTRAINT IF EXISTS mod_{$column}_foreign");
        }
        foreach ([
            'priced_on', 'unit_price_snapshot', 'pricing_unit_id', 'pricing_qty',
            'conversion_factor_snapshot', 'base_unit_id', 'base_qty', 'transaction_unit_id',
        ] as $column) {
            $this->forge->dropColumn('material_order_details', $column);
        }

        foreach (['pricing_unit_id', 'berat_unit_id'] as $column) {
            $this->db->query("ALTER TABLE pricelists DROP CONSTRAINT IF EXISTS pricelists_{$column}_foreign");
            if ($this->db->fieldExists($column, 'pricelists')) {
                $this->forge->dropColumn('pricelists', $column);
            }
        }

        $this->db->query('ALTER TABLE main_pricelist_details DROP CONSTRAINT IF EXISTS chk_mpd_revision_positive');
        $this->db->query('ALTER TABLE main_pricelist_details DROP CONSTRAINT IF EXISTS chk_mpd_money_nonneg');

        // PERINGATAN (§145): mengembalikan tipe ke INTEGER MEMBULATKAN nilai
        // pecahan. Jangan jalankan pada database berisi data tanpa backup.
        $this->db->query('ALTER TABLE main_pricelist_details ALTER COLUMN compound_price TYPE VARCHAR(255)');
        $this->db->query('ALTER TABLE main_pricelist_details ALTER COLUMN berat_bahan TYPE INTEGER USING ROUND(berat_bahan)');
        foreach (self::MONEY_COLUMNS as $column) {
            $this->db->query("ALTER TABLE main_pricelist_details ALTER COLUMN {$column} TYPE INTEGER USING ROUND({$column})");
        }

        foreach (['pricing_unit_id', 'berat_unit_id'] as $column) {
            $this->db->query("ALTER TABLE main_pricelist_details DROP CONSTRAINT IF EXISTS mpd_{$column}_foreign");
        }
        foreach (['revision', 'berat_unit_id', 'pricing_unit_id'] as $column) {
            $this->forge->dropColumn('main_pricelist_details', $column);
        }
    }
}
