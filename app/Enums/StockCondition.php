<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Kondisi fisik stok (AUDIT_AND_REFACTOR.md §22, §58, §105, §111).
 *
 * Sebelum ini stok hanya punya satu angka, sehingga barang yang ditolak IRC
 * tidak punya tempat sama sekali: pada penerimaan 10 dengan 8 diterima-baik,
 * subcon berkurang 10 dan IRC bertambah 8 — dua unit sisanya menguap dari
 * ledger, hanya tercatat sebagai baris `fg_rejections` tanpa saldo.
 *
 * §58 memang meminta keadaan karantina lebih dulu sebelum nasibnya diputuskan.
 * Kondisi di bawah memperluasnya menjadi klasifikasi yang dapat dibaca di layar
 * Main Product (§111).
 *
 * **Disimpan sebagai KOLOM, bukan baris.** Ada tujuh query yang menjoin
 * `main_product_details` lewat (produk, subcon) — termasuk perhitungan
 * kebutuhan BOM. Kalau tiap kondisi menjadi baris tersendiri, join itu mendadak
 * cocok ke banyak baris dan kebutuhan material terhitung berlipat, diam-diam.
 * Dengan kolom, `quantity` mempertahankan artinya persis seperti sekarang dan
 * ketujuh query itu tetap benar tanpa disentuh.
 */
enum StockCondition: string
{
    /** Siap dipakai produksi maupun dikirim. */
    case GOOD = 'GOOD';

    /** Ditolak saat penerimaan, menunggu keputusan (§58). */
    case QUARANTINE = 'QUARANTINE';

    /** Sudah dipastikan cacat; tidak akan dipakai. */
    case DAMAGED = 'DAMAGED';

    /** Sedang diperbaiki. */
    case REWORK = 'REWORK';

    /**
     * Kolom saldo untuk kondisi ini pada `main_product_details`.
     *
     * `GOOD` sengaja memakai kolom `quantity` yang sudah ada — itulah yang
     * membuat seluruh perhitungan lama tetap benar tanpa perubahan.
     */
    public function column(): string
    {
        return match ($this) {
            self::GOOD       => 'quantity',
            self::QUARANTINE => 'quantity_quarantine',
            self::DAMAGED    => 'quantity_damaged',
            self::REWORK     => 'quantity_rework',
        };
    }

    /**
     * Apakah kondisi ini dihitung sebagai stok yang tersedia (§22)?
     *
     * Hanya barang baik. Kalau tidak, barang rusak akan tampak siap pakai di
     * perencanaan — dan kekurangannya baru ketahuan saat produksi berjalan.
     */
    public function countsAsAvailable(): bool
    {
        return $this === self::GOOD;
    }

    public function label(): string
    {
        return match ($this) {
            self::GOOD       => 'Baik',
            self::QUARANTINE => 'Karantina',
            self::DAMAGED    => 'Rusak',
            self::REWORK     => 'Perbaikan',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
