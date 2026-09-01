<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Jenis mutasi persediaan (AUDIT_AND_REFACTOR.md §59, §105).
 *
 * Setiap perubahan stok harus punya SEBAB yang bernama. Sebelum ini stok
 * diubah dengan `update(['quantity' => $newQty])` di sepuluh tempat, dan sebab
 * perubahannya hanya dapat ditebak dari nama berkas pemanggilnya.
 *
 * Daftar di bawah mengikuti §59, ditambah jenis yang memang ada pada alur jalur
 * B (retur) dan satu jenis khusus migrasi (§103).
 */
enum InventoryMovementType: string
{
    /** Saldo awal saat ledger mulai dipakai — bukan kejadian bisnis (§88, §103). */
    case OPENING_BALANCE = 'OPENING_BALANCE';

    /** Subcon menerima material dari IRC (§37). Bertambah sebesar QTY DITERIMA. */
    case MATERIAL_RECEIPT = 'MATERIAL_RECEIPT';

    /** Material dikeluarkan ke produksi (§42). */
    case PRODUCTION_ISSUE = 'PRODUCTION_ISSUE';

    /** Sisa material dikembalikan dari produksi (§43). */
    case PRODUCTION_RETURN = 'PRODUCTION_RETURN';

    /** FG masuk persediaan subcon setelah QC final (§51). */
    case FG_PRODUCTION = 'FG_PRODUCTION';

    /** FG dikirim subcon ke IRC (§54). */
    case FG_SHIPMENT = 'FG_SHIPMENT';

    /** FG diterima DAN diterima-baik oleh IRC (§56, §57). */
    case FG_RECEIPT_IRC = 'FG_RECEIPT_IRC';

    /** Material keluar dari gudang pengirim saat surat jalan dikonfirmasi. */
    case MATERIAL_DELIVERY_OUT = 'MATERIAL_DELIVERY_OUT';

    /**
     * Pembatalan mutasi sebelumnya (§66).
     *
     * Dokumen final tidak disunting; koreksinya berupa mutasi lawan yang berdiri
     * sendiri, sehingga kejadian aslinya tetap terbaca di riwayat. Arahnya bebas
     * karena bergantung pada apa yang dibatalkan — `note` yang menjelaskannya.
     */
    case REVERSAL = 'REVERSAL';

    /** Barang dikembalikan (retur). */
    case RETUR_IN = 'RETUR_IN';

    /** Barang keluar karena retur. */
    case RETUR_OUT = 'RETUR_OUT';

    /** Selisih hasil stock opname (§60). Tidak boleh dipakai untuk menutupi bug. */
    case STOCK_ADJUSTMENT = 'STOCK_ADJUSTMENT';

    /**
     * Arah yang WAJAR bagi jenis ini: +1 menambah, -1 mengurangi, 0 bebas.
     *
     * Dipakai sebagai penjaga, bukan sebagai penentu: `STOCK_ADJUSTMENT` memang
     * boleh dua arah (§60), sedangkan `MATERIAL_RECEIPT` yang bernilai negatif
     * hampir pasti tanda ada tanda yang tertukar di pemanggilnya.
     */
    public function expectedDirection(): int
    {
        return match ($this) {
            self::MATERIAL_RECEIPT,
            self::PRODUCTION_RETURN,
            self::FG_PRODUCTION,
            self::FG_RECEIPT_IRC,
            self::RETUR_IN => 1,

            self::PRODUCTION_ISSUE,
            self::FG_SHIPMENT,
            self::MATERIAL_DELIVERY_OUT,
            self::RETUR_OUT => -1,

            self::OPENING_BALANCE,
            self::REVERSAL,
            self::STOCK_ADJUSTMENT => 0,
        };
    }

    /** Label untuk layar riwayat persediaan (§61). */
    public function label(): string
    {
        return match ($this) {
            self::OPENING_BALANCE   => 'Saldo Awal',
            self::MATERIAL_RECEIPT  => 'Penerimaan Material',
            self::PRODUCTION_ISSUE  => 'Pengeluaran ke Produksi',
            self::PRODUCTION_RETURN => 'Pengembalian dari Produksi',
            self::FG_PRODUCTION     => 'Hasil Produksi (FG)',
            self::FG_SHIPMENT       => 'Pengiriman FG',
            self::FG_RECEIPT_IRC    => 'Penerimaan FG oleh IRC',
            self::MATERIAL_DELIVERY_OUT => 'Pengiriman Material Keluar',
            self::REVERSAL          => 'Pembatalan Mutasi',
            self::RETUR_IN          => 'Retur Masuk',
            self::RETUR_OUT         => 'Retur Keluar',
            self::STOCK_ADJUSTMENT  => 'Penyesuaian Stok',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
