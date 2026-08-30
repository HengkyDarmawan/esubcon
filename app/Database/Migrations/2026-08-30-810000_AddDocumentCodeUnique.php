<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Nomor dokumen wajib unik (AUDIT_AND_REFACTOR.md §62, §85).
 *
 * §62 menyebut syaratnya berurutan: dihasilkan server-side, unik, aman dari
 * balapan, **dan dijaga unique constraint PostgreSQL**. Port 1 mengerjakan tiga
 * yang pertama lewat `DocumentCodeService` — `INSERT … ON CONFLICT … RETURNING`,
 * benar-benar atomik. Yang keempat tidak pernah dipasang.
 *
 * Akibatnya penjagaannya hanya sekuat satu jalur kode. Tabel baru sejak port 13
 * (`material_requests`, `material_issues`, `material_returns`) memang punya
 * unique constraint. Justru tiga dokumen dengan lalu lintas TERTINGGI yang
 * tidak: schedule, surat jalan material, dan surat jalan barang jadi — semuanya
 * warisan `InitialSchema`. Kode kembar di sana berarti dua dokumen berbeda
 * menjawab satu nomor, dan seluruh rantai referensi (§63) menunjuk ke keduanya
 * sekaligus.
 *
 * ---------------------------------------------------------------------------
 * BARIS TERHAPUS TETAP MEMEGANG NOMORNYA
 * ---------------------------------------------------------------------------
 *
 * Constraint dipasang atas SELURUH baris, termasuk yang ber-`deleted_at`. Itu
 * disengaja: §62 menyatakan nomor dokumen tidak dapat diubah, dan §73 melarang
 * dokumen bisnis dihapus secara fisik. Sebuah nomor yang dipakai ulang setelah
 * dokumennya dinonaktifkan akan membuat riwayat lama menunjuk ke dokumen yang
 * salah.
 *
 * ---------------------------------------------------------------------------
 * BILA SUDAH ADA KODE KEMBAR
 * ---------------------------------------------------------------------------
 *
 * Migration ini BERHENTI dan menyebutkan barisnya, bukan memperbaiki sendiri.
 * §144 melarang perbaikan diam-diam atas data yang tidak konsisten: memberi
 * nomor baru berarti mengubah nomor dokumen yang mungkin sudah tercetak dan
 * dipakai untuk settlement (§27, §82), dan menghapus salah satunya berarti
 * membuang dokumen bisnis (§73). Keduanya keputusan manusia, bukan migration.
 */
final class AddDocumentCodeUnique extends Migration
{
    /** @var array<string, string> tabel => nama constraint */
    private const TABLES = [
        'transactions'         => 'uq_transactions_code',
        'delivery_materials'   => 'uq_delivery_materials_code',
        'delivery_products'    => 'uq_delivery_products_code',
        'transaction_services' => 'uq_transaction_services_code',
    ];

    public function up(): void
    {
        $this->assertNoDuplicates();

        foreach (self::TABLES as $table => $constraint) {
            $this->db->query(
                "CREATE UNIQUE INDEX IF NOT EXISTS {$constraint} ON {$table} (code)"
            );
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $constraint) {
            $this->db->query("DROP INDEX IF EXISTS {$constraint}");
        }
    }

    /**
     * Berhenti dengan laporan yang dapat ditindaklanjuti, bukan dengan
     * `duplicate key value violates…` (§107).
     */
    private function assertNoDuplicates(): void
    {
        $problems = [];

        foreach (array_keys(self::TABLES) as $table) {
            $rows = $this->db->query(
                "SELECT code, COUNT(*) AS n FROM {$table}
                 WHERE code IS NOT NULL
                 GROUP BY code HAVING COUNT(*) > 1
                 ORDER BY code"
            )->getResultArray();

            foreach ($rows as $row) {
                $problems[] = sprintf('  %s.code = %s (%s baris)', $table, $row['code'], $row['n']);
            }
        }

        if ($problems === []) {
            return;
        }

        throw new RuntimeException(
            "Ada nomor dokumen kembar, sehingga unique constraint §62 belum dapat dipasang.\n"
            . implode("\n", $problems)
            . "\n\nNomornya TIDAK diubah otomatis: nomor dokumen bersifat tetap (§62) dan dokumen\n"
            . "bisnis tidak dihapus secara fisik (§73). Tentukan sendiri mana yang sah, selesaikan\n"
            . "yang lain lewat pembatalan/revisi, lalu jalankan migration ini kembali."
        );
    }
}
