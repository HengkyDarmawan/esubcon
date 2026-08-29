<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Jenis dokumen bisnis, untuk rantai referensi
 * (AUDIT_AND_REFACTOR.md §63, §64, §105).
 *
 * Nilainya sengaja sama dengan kunci di `Config\DocumentCodes`, supaya satu
 * dokumen tidak punya dua nama berbeda tergantung dari mana ia dilihat.
 */
enum DocumentType: string
{
    /** Schedule / PO dari PT IRC — akar seluruh permintaan (§18). */
    case TRANSACTION = 'transaction';

    /** Permintaan material dari subcon, hulu dari PO material (§28). */
    case MATERIAL_REQUEST = 'material_request';

    /** PO material yang terbit dari sebuah schedule (§27). */
    case MATERIAL_ORDER = 'material_order';

    /** Surat jalan material, IRC -> subcon (§36). */
    case DELIVERY_MATERIAL = 'delivery_material';

    /** Surat jalan finished good, subcon -> IRC (§54). */
    case DELIVERY_PRODUCT = 'delivery_product';

    /** Produksi & QC (§39, §47). */
    case CHECKUP = 'checkup';

    /** Retur. */
    case RETUR = 'retur';

    /** Tabel penyimpan dokumen ini. */
    public function table(): string
    {
        return match ($this) {
            self::TRANSACTION       => 'transactions',
            self::MATERIAL_REQUEST  => 'material_requests',
            self::MATERIAL_ORDER    => 'material_orders',
            self::DELIVERY_MATERIAL => 'delivery_materials',
            self::DELIVERY_PRODUCT  => 'delivery_products',
            self::CHECKUP           => 'checkups',
            self::RETUR             => 'returs',
        };
    }

    /**
     * Kolom yang memuat nomor dokumen.
     *
     * `checkups` sengaja mengembalikan `null`: dokumen produksi di jalur ini
     * tidak punya nomor sendiri, dan §110 melarang menampilkan id internal
     * sebagai gantinya — jadi yang ditampilkan adalah lot produksinya.
     */
    public function codeColumn(): ?string
    {
        return match ($this) {
            self::TRANSACTION       => 'code',
            self::MATERIAL_REQUEST  => 'code',
            self::MATERIAL_ORDER    => 'order_number',
            self::DELIVERY_MATERIAL => 'code',
            self::DELIVERY_PRODUCT  => 'code',
            self::CHECKUP           => 'lot_produksi',
            self::RETUR             => 'code',
        };
    }

    /** Label untuk layar telusur (§65). */
    public function label(): string
    {
        return match ($this) {
            self::TRANSACTION       => 'Schedule',
            self::MATERIAL_REQUEST  => 'Permintaan Material',
            self::MATERIAL_ORDER    => 'PO Material',
            self::DELIVERY_MATERIAL => 'Surat Jalan Material',
            self::DELIVERY_PRODUCT  => 'Surat Jalan FG',
            self::CHECKUP           => 'Produksi / QC',
            self::RETUR             => 'Retur',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
