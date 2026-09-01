<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Nasib barang jadi yang ditolak PT IRC (AUDIT_AND_REFACTOR.md §58, §105).
 *
 * §58 melarang menambahkan barang tolak ke stok FG normal IRC begitu saja, dan
 * meminta keadaan karantina lebih dulu. Nasibnya kemudian ditentukan secara
 * sadar — itulah daftar di bawah ini.
 *
 * §58 juga membolehkan daftar yang lebih sederhana bila cakupannya belum
 * membutuhkan semuanya, asalkan rancangannya dapat diperluas. Kelima keadaan
 * dicantumkan sekarang karena masing-masing berakibat berbeda pada stok, dan
 * membedakannya belakangan jauh lebih mahal daripada di awal.
 */
enum FgRejectionDisposition: string
{
    /** Belum diputuskan — inilah keadaan awal setiap barang tolak (§58). */
    case QUARANTINE = 'QUARANTINE';

    /** Dikembalikan ke subcon. */
    case RETURN_TO_SUBCON = 'RETURN_TO_SUBCON';

    /** Diperbaiki subcon lalu dikirim ulang. */
    case REWORK = 'REWORK';

    /** Dimusnahkan. */
    case SCRAP = 'SCRAP';

    /** Diterima dengan penyimpangan — dan HANYA ini yang menambah stok IRC. */
    case ACCEPT_WITH_DEVIATION = 'ACCEPT_WITH_DEVIATION';

    /**
     * Apakah keputusan ini memasukkan barangnya ke stok FG normal IRC?
     *
     * Hanya satu yang benar. §58 menyebutnya secara khusus: barang tolak tidak
     * boleh diam-diam menjadi stok baik — kecuali memang diputuskan demikian,
     * dan keputusan itu tercatat.
     */
    public function addsToIrcStock(): bool
    {
        return $this === self::ACCEPT_WITH_DEVIATION;
    }

    /** Apakah barangnya kembali menjadi tanggungan subcon? */
    public function returnsToSubcon(): bool
    {
        return $this === self::RETURN_TO_SUBCON || $this === self::REWORK;
    }

    /** Keputusan akhir — tidak dapat diubah lagi tanpa revisi (§66). */
    public function isFinal(): bool
    {
        return $this !== self::QUARANTINE;
    }

    public function label(): string
    {
        return match ($this) {
            self::QUARANTINE            => 'Karantina (belum diputuskan)',
            self::RETURN_TO_SUBCON      => 'Dikembalikan ke Subcon',
            self::REWORK                => 'Perbaikan (Rework)',
            self::SCRAP                 => 'Dimusnahkan',
            self::ACCEPT_WITH_DEVIATION => 'Diterima dengan Penyimpangan',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
