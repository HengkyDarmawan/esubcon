<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Uang pada baris PO material tidak boleh bertipe INTEGER
 * (AUDIT_AND_REFACTOR.md §13, §27, §82).
 *
 * `material_order_details.unit_price` dan `total_price` bertipe INTEGER,
 * padahal keduanya adalah angka yang dipakai untuk settlement (§27).
 *
 * Selama subtotal dihitung `qty * price` dengan keduanya bilangan bulat,
 * masalahnya tidak terlihat. Begitu §12 dijalankan — kuantitas dikonversi lebih
 * dulu ke satuan harga — hasilnya menjadi pecahan:
 *
 *     500 GRAM -> 0,5 KG
 *     0,5 x Rp20.000 = Rp10.000,00
 *
 * dan PostgreSQL MENOLAK menyimpannya:
 *
 *     ERROR: invalid input syntax for type integer: "20000.00"
 *
 * Jadi kolom ini bukan sekadar kurang presisi, melainkan penghalang nyata bagi
 * perbaikan C-01. Migration 2026-08-29-130000 sudah melakukan hal yang sama
 * untuk `main_pricelist_details`; ini melengkapinya di sisi transaksi.
 *
 * Nilai yang sudah ada aman: INTEGER -> NUMERIC(15,2) memperlebar, tidak
 * memotong.
 */
final class FixMaterialOrderDetailMoneyTypes extends Migration
{
    private const MONEY_COLUMNS = ['unit_price', 'total_price'];

    public function up(): void
    {
        foreach (self::MONEY_COLUMNS as $column) {
            $this->db->query("ALTER TABLE material_order_details ALTER COLUMN {$column} TYPE NUMERIC(15,2)");
        }

        $this->db->query(
            'ALTER TABLE material_order_details ADD CONSTRAINT chk_mod_money_nonneg
             CHECK (' . implode(' AND ', array_map(
                 static fn (string $c): string => "({$c} IS NULL OR {$c} >= 0)",
                 self::MONEY_COLUMNS,
             )) . ')'
        );
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE material_order_details DROP CONSTRAINT IF EXISTS chk_mod_money_nonneg');

        // PERINGATAN (§145): kembali ke INTEGER MEMBULATKAN nilai pecahan.
        // Jangan jalankan pada database berisi data tanpa backup.
        foreach (self::MONEY_COLUMNS as $column) {
            $this->db->query("ALTER TABLE material_order_details ALTER COLUMN {$column} TYPE INTEGER USING ROUND({$column})");
        }
    }
}
