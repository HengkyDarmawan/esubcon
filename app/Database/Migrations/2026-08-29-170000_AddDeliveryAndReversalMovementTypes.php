<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\InventoryMovementType;
use CodeIgniter\Database\Migration;

/**
 * Dua jenis mutasi tambahan (AUDIT_AND_REFACTOR.md §59, §66).
 *
 * Saat jalur pengiriman dipindahkan ke ledger, dua kejadian ternyata belum
 * punya nama:
 *
 *   - `MATERIAL_DELIVERY_OUT` — material keluar dari gudang pengirim saat surat
 *     jalan dikonfirmasi. Berbeda dari `FG_SHIPMENT`, yang khusus barang jadi.
 *   - `REVERSAL` — pembatalan mutasi sebelumnya ketika surat jalan disunting
 *     atau dibatalkan. §66 melarang menyunting dokumen final; koreksinya harus
 *     berupa mutasi lawan yang berdiri sendiri, sehingga kejadian aslinya tetap
 *     terbaca di riwayat.
 *
 * Memaksakan keduanya menjadi `STOCK_ADJUSTMENT` akan membuat penyesuaian hasil
 * stock opname (§60) tidak dapat dibedakan dari pergerakan biasa — dan justru
 * penyesuaian itulah yang paling perlu terlihat.
 *
 * Constraint disusun ulang dari enum, bukan ditulis manual, supaya daftarnya
 * tidak dapat berbeda antara kode dan database.
 */
final class AddDeliveryAndReversalMovementTypes extends Migration
{
    public function up(): void
    {
        $this->rebuildCheck();
    }

    public function down(): void
    {
        // Tidak dapat dikembalikan dengan aman: bila sudah ada baris memakai
        // jenis baru, menyempitkan constraint akan gagal — dan menghapus
        // barisnya berarti menghapus sejarah (§73, §145).
        $this->rebuildCheck();
    }

    private function rebuildCheck(): void
    {
        $types = implode(', ', array_map(
            static fn (string $t): string => "'{$t}'",
            InventoryMovementType::values(),
        ));

        $this->db->query('ALTER TABLE inventory_movements DROP CONSTRAINT IF EXISTS chk_im_type');
        $this->db->query("ALTER TABLE inventory_movements ADD CONSTRAINT chk_im_type CHECK (movement_type IN ({$types}))");
    }
}
