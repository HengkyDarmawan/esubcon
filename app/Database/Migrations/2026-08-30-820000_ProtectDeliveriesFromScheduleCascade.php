<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Surat jalan tidak ikut lenyap bersama schedule-nya (AUDIT_AND_REFACTOR.md §66, §73, §85).
 *
 * `delivery_materials.transaction_id` dan `delivery_products.transaction_id`
 * dideklarasikan `ON DELETE CASCADE`. Akibatnya menghapus satu schedule tidak
 * hanya menghapus schedule itu — ia ikut **melenyapkan seluruh surat jalannya**,
 * dan lewat cascade masing-masing, seluruh barisnya.
 *
 * Surat jalan yang sudah `confirm` adalah dokumen final (§66). Stoknya sudah
 * bergerak, dan mutasinya tercatat di `inventory_movements` — tabel yang
 * append-only dan tidak ikut terhapus. Yang tersisa setelah cascade adalah
 * mutasi persediaan yang menunjuk ke dokumen yang tidak lagi ada: saldo tetap
 * benar, tetapi **alasannya hilang**, dan §59/§61 justru meminta setiap baris
 * riwayat dapat ditelusuri kembali ke dokumennya.
 *
 * §73 menyatakannya langsung: dokumen bisnis transaksional pada dasarnya tidak
 * dihapus secara fisik. Sebuah `ON DELETE CASCADE` adalah lawan dari aturan itu,
 * dipasang diam-diam di lapisan yang paling sulit dilihat.
 *
 * Port 36 memasang penjagaan di service (`assertHardDeletable()`), dan penjagaan
 * itu sendiri sudah cukup untuk pemakaian normal. Migration ini lapis keduanya,
 * di tempat yang tidak dapat dilewati: siapa pun yang menghapus schedule lewat
 * jalur lain — SQL langsung, skrip pemeliharaan, modul yang belum ada — akan
 * ditolak database, bukan diam-diam menghancurkan dokumen final.
 *
 * `ON UPDATE CASCADE` dipertahankan: mengubah id schedule bukan penghapusan.
 */
final class ProtectDeliveriesFromScheduleCascade extends Migration
{
    /** @var array<string, string> tabel => nama constraint */
    private const CONSTRAINTS = [
        'delivery_materials' => 'delivery_materials_transaction_id_foreign',
        'delivery_products'  => 'delivery_products_transaction_id_foreign',
    ];

    public function up(): void
    {
        $this->rebuild('RESTRICT');
    }

    public function down(): void
    {
        $this->rebuild('CASCADE');
    }

    private function rebuild(string $onDelete): void
    {
        foreach (self::CONSTRAINTS as $table => $constraint) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            $this->db->query("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$constraint}");
            $this->db->query(
                "ALTER TABLE {$table} ADD CONSTRAINT {$constraint}
                 FOREIGN KEY (transaction_id) REFERENCES transactions(id)
                 ON UPDATE CASCADE ON DELETE {$onDelete}"
            );
        }
    }
}
