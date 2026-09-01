<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\StockCondition;
use CodeIgniter\Database\Migration;

/**
 * Kondisi fisik stok (AUDIT_AND_REFACTOR.md §22, §57, §58, §111).
 *
 * Selama ini stok hanya punya satu angka, dan itu membuat barang yang ditolak
 * IRC tidak punya tempat sama sekali. Pada penerimaan 10 dengan 8 diterima-baik:
 *
 *     subcon  FG_SHIPMENT      -10
 *     IRC     FG_RECEIPT_IRC    +8
 *              selisih kirim-terima = 0 -> tidak ada REVERSAL
 *                              -----
 *                               -2   <- dua unit tanpa tempat di mana pun
 *
 * Dua unit itu tercatat sebagai baris `fg_rejections` — sebuah FAKTA, tetapi
 * tanpa SALDO. Secara fisik ia ada di gudang IRC; menurut ledger ia tidak ada.
 *
 * Migration ini memberinya tempat. §58 meminta keadaan karantina sebelum
 * nasibnya diputuskan; §111 meminta rinciannya terbaca di layar Main Product.
 *
 * **Kondisi disimpan sebagai KOLOM, bukan baris.** Ada tujuh query yang menjoin
 * `main_product_details` lewat (produk, subcon) — termasuk perhitungan kebutuhan
 * BOM di `Transactions.php`. Kalau tiap kondisi menjadi baris tersendiri, join
 * itu mendadak cocok ke banyak baris dan kebutuhan material terhitung berlipat,
 * diam-diam. Sebagai kolom, `quantity` mempertahankan artinya persis seperti
 * sekarang dan ketujuh query itu tetap benar tanpa disentuh.
 *
 * §142 dipegang: `quantity` TIDAK disentuh, TIDAK ditafsirkan ulang, dan seluruh
 * mutasi yang sudah ada ditandai `GOOD` — itu memang artinya selama ini.
 */
final class AddStockConditions extends Migration
{
    public function up(): void
    {
        $this->addBalanceColumns();
        $this->addMovementCondition();
    }

    /**
     * Satu kolom saldo per kondisi selain BAIK.
     *
     * `GOOD` sengaja tetap memakai `quantity`: itulah yang membuat seluruh
     * perhitungan lama — Available, BOM, perencanaan, pemenuhan — tetap benar
     * tanpa satu pun query diubah.
     */
    private function addBalanceColumns(): void
    {
        $fields = [];

        foreach (StockCondition::cases() as $condition) {
            if ($condition === StockCondition::GOOD) {
                continue;
            }

            $fields[$condition->column()] = [
                'type'       => 'NUMERIC',
                'constraint' => '20,6',
                'null'       => false,
                'default'    => 0,
            ];
        }

        $this->forge->addColumn('main_product_details', $fields);

        // Saldo kondisi tidak boleh negatif. Dijaga database, bukan hanya oleh
        // service: invarian yang hanya dijaga kode akan bocor lewat jalur yang
        // belum terjaga. `quantity` sengaja TIDAK diikutkan — jalur lama masih
        // boleh menghasilkan saldo negatif pada keadaan tertentu, dan
        // menyempitkannya di sini akan menggagalkan migrasi pada data yang ada.
        $checks = implode(' AND ', array_map(
            static fn (StockCondition $c): string => "{$c->column()} >= 0",
            array_values(array_filter(
                StockCondition::cases(),
                static fn (StockCondition $c): bool => $c !== StockCondition::GOOD,
            )),
        ));

        $this->db->query('ALTER TABLE main_product_details DROP CONSTRAINT IF EXISTS chk_mpd_conditions_nonnegative');
        $this->db->query(
            "ALTER TABLE main_product_details ADD CONSTRAINT chk_mpd_conditions_nonnegative CHECK ({$checks})"
        );
    }

    /**
     * Setiap mutasi menyatakan kondisi mana yang bergerak.
     *
     * Tanpa ini ledger tidak dapat menjelaskan saldo per kondisi, dan
     * `reconcile()` hanya dapat membuktikan totalnya — padahal justru pemisahan
     * per kondisi yang sedang dijaga.
     */
    private function addMovementCondition(): void
    {
        $this->forge->addColumn('inventory_movements', [
            'stock_condition' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'null'       => false,
                'default'    => StockCondition::GOOD->value,
            ],
        ]);

        $conditions = implode(', ', array_map(
            static fn (string $c): string => "'{$c}'",
            StockCondition::values(),
        ));

        $this->db->query('ALTER TABLE inventory_movements DROP CONSTRAINT IF EXISTS chk_im_condition');
        $this->db->query(
            "ALTER TABLE inventory_movements ADD CONSTRAINT chk_im_condition CHECK (stock_condition IN ({$conditions}))"
        );

        // Reconcile menjumlah per (baris stok, kondisi); tanpa indeks ini ia
        // memindai seluruh ledger setiap kali dijalankan.
        $this->db->query(
            'CREATE INDEX IF NOT EXISTS idx_im_detail_condition
                 ON inventory_movements (main_product_detail_id, stock_condition)'
        );
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS idx_im_detail_condition');
        $this->db->query('ALTER TABLE inventory_movements DROP CONSTRAINT IF EXISTS chk_im_condition');
        $this->forge->dropColumn('inventory_movements', 'stock_condition');

        $this->db->query('ALTER TABLE main_product_details DROP CONSTRAINT IF EXISTS chk_mpd_conditions_nonnegative');

        foreach (StockCondition::cases() as $condition) {
            if ($condition === StockCondition::GOOD) {
                continue;
            }

            $this->forge->dropColumn('main_product_details', $condition->column());
        }
    }
}
