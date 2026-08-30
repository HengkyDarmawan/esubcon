<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Baris operasional wajib punya pemilik (AUDIT_AND_REFACTOR.md §5, §85).
 *
 * §5 meminta isolasi antar-subcon ditegakkan di sisi server, dan port 37 sudah
 * memasang 41 penjaga yang mengerjakannya. Seluruh penjagaan itu bertumpu pada
 * satu hal: **`subcon_id` benar-benar terisi**.
 *
 * Empat tabel warisan masih membolehkannya NULL. Sebuah baris tanpa pemilik
 * lolos dari `whereIn('subcon_id', $allowed)` — bukan karena penjaganya salah,
 * melainkan karena tidak ada nilai yang dapat dibandingkan. Ia menjadi baris
 * yang tidak terlihat oleh siapa pun, termasuk pemiliknya sendiri, dan tetap
 * ada di tabel.
 *
 * Tabel yang lahir sejak port 13 sudah `NOT NULL` (`material_requests`,
 * `material_issues`, `material_returns`); yang empat ini tertinggal.
 *
 * ---------------------------------------------------------------------------
 * DIKERJAKAN SEKARANG KARENA JENDELANYA SEDANG TERBUKA
 * ---------------------------------------------------------------------------
 *
 * Saat migration ini ditulis, **nol baris** yang `subcon_id`-nya NULL di
 * keempat tabel. Artinya `SET NOT NULL` lolos tanpa backfill dan tanpa
 * keputusan apa pun.
 *
 * Jendela itu menyempit seiring data bertambah: satu baris tanpa pemilik saja
 * sudah cukup untuk menjadikan ini pekerjaan yang butuh penelusuran manual.
 *
 * ---------------------------------------------------------------------------
 * BILA TERNYATA SUDAH ADA BARIS TANPA PEMILIK
 * ---------------------------------------------------------------------------
 *
 * Migration ini BERHENTI dan menyebutkan jumlahnya, bukan menebak pemiliknya.
 * §144 melarang perbaikan diam-diam atas data yang tidak konsisten — dan
 * menebak pemilik sebuah schedule berarti menyerahkan pekerjaan dan kewajiban
 * produksi kepada perusahaan yang belum tentu benar.
 */
final class RequireOwnerOnScopedTables extends Migration
{
    /** @var list<string> */
    private const TABLES = [
        'transactions',
        'main_product_details',
        'materials',
        'products',
    ];

    public function up(): void
    {
        $this->assertNoOrphans();

        foreach (self::TABLES as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('subcon_id', $table)) {
                $this->db->query("ALTER TABLE {$table} ALTER COLUMN subcon_id SET NOT NULL");
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('subcon_id', $table)) {
                $this->db->query("ALTER TABLE {$table} ALTER COLUMN subcon_id DROP NOT NULL");
            }
        }
    }

    /**
     * Berhenti dengan laporan yang dapat ditindaklanjuti, bukan dengan
     * `column contains null values` (§107).
     */
    private function assertNoOrphans(): void
    {
        $problems = [];

        foreach (self::TABLES as $table) {
            if (! $this->db->tableExists($table) || ! $this->db->fieldExists('subcon_id', $table)) {
                continue;
            }

            $n = (int) $this->db->query(
                "SELECT COUNT(*) AS n FROM {$table} WHERE subcon_id IS NULL"
            )->getFirstRow('array')['n'];

            if ($n > 0) {
                $problems[] = sprintf('  %s — %d baris tanpa subcon_id', $table, $n);
            }
        }

        if ($problems === []) {
            return;
        }

        throw new RuntimeException(
            "Ada baris operasional tanpa pemilik, sehingga NOT NULL §5 belum dapat dipasang.\n"
            . implode("\n", $problems)
            . "\n\nPemiliknya TIDAK ditebak otomatis: menebak pemilik sebuah schedule berarti\n"
            . "menyerahkan kewajiban produksi kepada perusahaan yang belum tentu benar (§144).\n"
            . "Tentukan pemilik tiap baris lebih dulu, lalu jalankan migration ini kembali.\n\n"
            . "Baris seperti ini tidak terlihat oleh penjagaan §5 mana pun — ia tidak muncul\n"
            . "bagi subcon mana pun, termasuk yang seharusnya memilikinya."
        );
    }
}
