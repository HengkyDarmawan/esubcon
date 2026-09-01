<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Arah perpindahan barang pada satu retur
 * (AUDIT_AND_REFACTOR.md §34, §35, §37, §58).
 *
 * Retur berjalan dua arah, dan keduanya berperilaku berbeda pada stok:
 *
 * **Material, subcon -> IRC.** Subcon menerima material untuk dikerjakan; yang
 * tidak terpakai atau tidak sesuai dikembalikan. Stok subcon berkurang. Stok
 * IRC TIDAK bertambah: §34/§35 menempatkan material IRC di luar ledger per-subcon
 * ini, sehingga menambahkannya di sini akan menciptakan barang yang tidak pernah
 * dihitung keluar. Bukti terimanya tetap diterbitkan.
 *
 * **Barang jadi, IRC -> subcon.** FG yang tidak lolos standar dikembalikan
 * kepada yang mengerjakannya. Karantina IRC berkurang, stok subcon bertambah —
 * kedua sisinya ada di ledger, sehingga jumlahnya harus tetap.
 *
 * Arahnya disimpan pada dokumen, bukan disimpulkan dari jenis barangnya:
 * material yang dikembalikan IRC ke subcon dan FG yang dikembalikan subcon ke
 * IRC sama-sama mungkin, dan menebaknya dari kategori produk akan salah pada
 * kejadian yang justru paling perlu dicatat dengan benar.
 */
enum ReturDirection: string
{
    /** Subcon mengembalikan material kepada IRC. */
    case MATERIAL_TO_IRC = 'MATERIAL_TO_IRC';

    /** IRC mengembalikan barang jadi kepada subcon. */
    case FG_TO_SUBCON = 'FG_TO_SUBCON';

    /**
     * Apakah sisi PENERIMA menambah stok pada ledger?
     *
     * Hanya retur FG. Material yang kembali ke IRC memang tidak bertambah di
     * mana pun (§34/§35) — dan itu bukan kelalaian, melainkan batas ledger ini.
     */
    public function creditsReceiver(): bool
    {
        return $this === self::FG_TO_SUBCON;
    }

    /** Kondisi barang saat diterima pihak tujuan, bila tidak ditentukan lain. */
    public function defaultConditionIn(): StockCondition
    {
        return match ($this) {
            // Barang jadi yang dikembalikan menjadi tanggungan subcon lagi:
            // ia akan diperbaiki atau dikerjakan ulang, jadi masuk sebagai
            // barang yang siap ditangani, bukan barang cacat milik IRC.
            self::FG_TO_SUBCON    => StockCondition::GOOD,
            self::MATERIAL_TO_IRC => StockCondition::GOOD,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::MATERIAL_TO_IRC => 'Retur Material ke IRC',
            self::FG_TO_SUBCON    => 'Retur Barang Jadi ke Subcon',
        };
    }

    /** Kode dokumen yang dipakai, supaya kedua arah bernomor terpisah (§62). */
    public function documentCodeKey(): string
    {
        return match ($this) {
            self::MATERIAL_TO_IRC => 'retur',
            self::FG_TO_SUBCON    => 'retur_fg',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
