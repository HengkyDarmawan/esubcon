<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Baris yang sudah dihapus lunak — bahan uji layar Restore dan Force Delete
 * (AUDIT_AND_REFACTOR.md §19, §63, §64, §66).
 *
 * Dijalankan PALING AKHIR, setelah seluruh dokumen terbentuk. Kalau tidak,
 * seeder berikutnya akan mencari baris yang sudah ditandai terhapus dan
 * menemukannya — `DemoSeedTrait::idOf()` memang tidak menyaring `deleted_at`,
 * dan memang sebaiknya tidak: yang perlu dijaga adalah URUTANNYA, bukan
 * membuat setiap pencarian ikut memikirkan penghapusan.
 *
 * ---------------------------------------------------------------------------
 * YANG DIPILIH, DAN MENGAPA JUSTRU YANG ITU
 *
 * Hanya sembilan tabel yang punya `deleted_at`; sisanya tidak mengenal hapus
 * lunak sama sekali. Dari yang sembilan itu, dipilih baris yang TIDAK dirujuk
 * dokumen aktif mana pun:
 *
 * - `machines` — mesin press, satu-satunya mesin yang tidak dipakai lot produksi;
 * - `units` — satuan `km`, tidak dipakai barang maupun konversi khusus;
 * - `transactions` — schedule DRAFT, yang menurut definisinya belum menurunkan
 *   apa pun (§19);
 * - `transaction_services` — PO jasa yang masih draft.
 *
 * Yang sengaja TIDAK disentuh: `subcons` dan `roles` (menghapusnya memutus
 * seluruh dataset), `users` (sudah ditangani `DemoUsersSeeder`, karena pengguna
 * yang dihapus adalah bagian dari susunan akun), `returs` dan `jurnal_umum`
 * (keduanya sudah punya pasangan angka yang harus tetap utuh — menghapus salah
 * satu jurnal membuat buku besar demo timpang).
 *
 * Pemilihan ini juga menjaga `php spark references:validate` tetap bersih:
 * tidak ada baris terhapus yang menjadi ujung rantai `document_references`.
 * ---------------------------------------------------------------------------
 */
final class DemoSoftDeletesSeeder extends Seeder
{
    use DemoSeedTrait;

    public function run(): void
    {
        $now = $this->now();

        $this->softDelete('machines', ['code' => 'MCH-004'], $now);
        $this->softDelete('units', ['name' => 'km'], $now);
        $this->softDelete('transactions', ['code' => 'DEMO-SCH-WKI-01'], $now);
        $this->softDelete('transaction_services', ['code' => 'DEMO-POJ-WKI-02'], $now);
    }

    /**
     * Tandai satu baris terhapus, kalau memang ada dan belum ditandai.
     *
     * Sengaja tidak memakai `idOf()` yang gagal keras: baris sasaran boleh saja
     * tidak ada di database yang sudah dipakai sebelumnya, dan itu bukan alasan
     * menggagalkan seluruh penyemaian.
     *
     * @param array<string, mixed> $where
     */
    private function softDelete(string $table, array $where, string $now): void
    {
        $this->db->table($table)
            ->where($where)
            ->where('deleted_at', null)
            ->update(['deleted_at' => $now]);
    }
}
