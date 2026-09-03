<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\BaseConnection;

/**
 * Naskah bersama seluruh seeder demo transaksi.
 *
 * Seeder master aman diulang karena `DemoSeedTrait::upsert()` mengunci baris
 * lewat kunci alami. Seeder TRANSAKSI tidak begitu: `MaterialRequestService`,
 * `ReturService`, dan kawan-kawannya menerbitkan nomor dokumen baru pada setiap
 * pemanggilan lewat `DocumentCodeService::next()` — memanggilnya dua kali
 * menghasilkan dua dokumen, bukan satu dokumen yang diperbarui.
 *
 * Karena itu tiap seeder transaksi memeriksa penandanya sendiri lebih dulu dan
 * keluar diam-diam bila sudah pernah jalan (`alreadySeeded()`). Untuk memulai
 * dari nol, jalankan `php spark demo:reset` — perintah itulah satu-satunya cara
 * yang benar untuk mengulang, bukan menyeed dua kali.
 *
 * Kode dokumen yang dibuat sendiri oleh seeder (jadwal, PO, surat jalan) diberi
 * awalan `DEMO-` supaya `demo:reset` dapat mengenali miliknya tanpa menyentuh
 * data lain di database yang sama. Dokumen yang nomornya diterbitkan
 * `DocumentCodeService` TIDAK diberi awalan — formatnya sudah baku dan
 * mengubahnya akan membuat nomor demo tampak berbeda dari nomor sungguhan;
 * `demo:reset` menelusurinya lewat relasi, bukan lewat awalan.
 */
final class DemoScenario
{
    /** Awalan pengenal dokumen buatan seeder demo. */
    public const MARKER = 'DEMO-';

    // --------------------------------------------------------------- pelaku

    /** Perusahaan induk — pemberi kerja. */
    public const IRC = 'IRC';

    /** Dua subcon penerima kerja. Sengaja dua, supaya isolasi §5 bisa diuji. */
    public const WKI  = 'WKI';
    public const NEXA = 'NEXA';

    /** @return list<string> subcon pelaksana produksi, bukan induk */
    public static function workingSubcons(): array
    {
        return [self::WKI, self::NEXA];
    }

    // -------------------------------------------------------------- katalog

    /**
     * Barang jadi. [kode, nama, satuan]
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    public const FINISHED_GOODS = [
        ['FG-KAOS-01',   'Kaos Oblong Lengan Pendek',    'pcs'],
        ['FG-KEMEJA-01', 'Kemeja Kerja Lengan Panjang',  'pcs'],
        ['FG-CELANA-01', 'Celana Kerja Katun',           'pcs'],
    ];

    /**
     * Material. [kode, nama, satuan]
     *
     * Satuannya sengaja beragam dimensi (berat dan kuantitas) supaya
     * `UnitConversionService` benar-benar terpakai, bukan sekadar ada.
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    public const MATERIALS = [
        ['MAT-KAIN-CTN',  'Kain Katun Combed 30s',      'kg'],
        ['MAT-KAIN-DRIL', 'Kain Drill Twill',           'kg'],
        ['MAT-BENANG',    'Benang Jahit Polyester',     'gram'],
        ['MAT-KANCING',   'Kancing Plastik 12mm',       'pcs'],
        ['MAT-RESLETING', 'Resleting YKK 20cm',         'pcs'],
    ];

    /**
     * Compound — bahan yang dicampur, bukan dijahit. Memberi kategori ketiga
     * supaya penyaring kategori di layar master punya isi.
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    public const COMPOUNDS = [
        ['CMP-PEWARNA', 'Pewarna Reaktif Biru', 'gram'],
    ];

    /**
     * Resep per barang jadi: kode material => kuantitas per pcs.
     *
     * @var array<string, array<string, string>>
     */
    public const BOM = [
        'FG-KAOS-01' => [
            'MAT-KAIN-CTN' => '0.22',
            'MAT-BENANG'   => '12',
            'CMP-PEWARNA'  => '3',
        ],
        'FG-KEMEJA-01' => [
            'MAT-KAIN-DRIL' => '0.45',
            'MAT-BENANG'    => '20',
            'MAT-KANCING'   => '9',
        ],
        'FG-CELANA-01' => [
            'MAT-KAIN-DRIL' => '0.60',
            'MAT-BENANG'    => '25',
            'MAT-RESLETING' => '1',
        ],
    ];

    /** @return list<string> semua kode material termasuk compound */
    public static function materialCodes(): array
    {
        return array_merge(
            array_column(self::MATERIALS, 0),
            array_column(self::COMPOUNDS, 0),
        );
    }

    /** @return list<string> */
    public static function finishedGoodCodes(): array
    {
        return array_column(self::FINISHED_GOODS, 0);
    }

    // --------------------------------------------------------------- waktu

    /**
     * Tanggal acuan naskah: 90 hari ke belakang.
     *
     * Dokumen demo sengaja tersebar ke belakang, bukan menumpuk di hari ini.
     * Laporan per bulan, grafik dashboard, dan penyaring rentang tanggal hanya
     * membuktikan dirinya bila datanya punya rentang.
     */
    public static function day(int $offsetFromStart): string
    {
        return date('Y-m-d', strtotime(sprintf('-%d days', max(0, 90 - $offsetFromStart))));
    }

    public static function dayTime(int $offsetFromStart): string
    {
        return self::day($offsetFromStart) . ' 08:00:00';
    }

    // ------------------------------------------------------------ idempoten

    /**
     * Sudahkah seeder ini pernah jalan? Dipakai untuk keluar lebih awal.
     *
     * Contoh: `alreadySeeded($db, 'transactions', 'code', DemoScenario::MARKER)`
     * memeriksa adanya baris yang kodenya BERAWALAN `DEMO-`.
     */
    public static function alreadySeeded(BaseConnection $db, string $table, string $column, string $prefix): bool
    {
        return $db->table($table)->like($column, $prefix, 'after')->countAllResults() > 0;
    }
}
