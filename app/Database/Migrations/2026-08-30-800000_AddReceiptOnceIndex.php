<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Satu baris dokumen tidak dapat diposting dua kali (AUDIT_AND_REFACTOR.md §72, §85, §102).
 *
 * §102 menyebut invariannya harfiah: **"Material receipt cannot be posted twice."**
 * §85 memintanya sebagai constraint database, bukan pemeriksaan di controller —
 * invarian yang hanya dijaga kode akan bocor lewat jalur yang belum terjaga.
 *
 * Sampai port ini satu-satunya penjaga adalah `if ($delivery['status'] === 'confirm')`
 * di `DeliveryMaterial::updateStatus()`, dibaca **sebelum** transaksinya dibuka,
 * tanpa kunci baris. Dua permintaan yang datang bersamaan sama-sama membaca
 * `pending`, sama-sama lolos, dan sama-sama memposting. Stoknya berlipat tanpa
 * ada barang yang datang — dan klik ganda sudah cukup untuk memicunya.
 *
 * ---------------------------------------------------------------------------
 * KENAPA BUKAN UNIQUE PADA SELURUH LEDGER
 * ---------------------------------------------------------------------------
 *
 * Godaannya adalah memasang unique index pada
 * `(document_type, document_id, document_item_id, movement_type)` dan menyebutnya
 * selesai. Kunci itu SALAH, dan salahnya sudah terbukti: ia menolak pembagian
 * baik/karantina milik port 32 — satu baris penerimaan yang sengaja memposting
 * dua mutasi, yang layak pakai dan yang ditahan (§58). Karena itu
 * `stock_condition` wajib ada di dalam kunci.
 *
 * `subcon_id` ikut, karena satu penerimaan menggerakkan dua pihak: stok subcon
 * bertambah dan gudang IRC berkurang (§34).
 *
 * ---------------------------------------------------------------------------
 * KENAPA HANYA TIGA JENIS MUTASI
 * ---------------------------------------------------------------------------
 *
 * Sebagian jalur memang memposting beberapa mutasi untuk satu dokumen, dan itu
 * rancangannya:
 *
 * - **Revisi QC (§49).** `CheckupStageService::postFinishedGoods()` memposting
 *   SELISIH terhadap yang sudah masuk, sehingga revisi menambah baris
 *   `FG_PRODUCTION`/`REVERSAL` kedua untuk checkup yang sama.
 * - **Pengeluaran material (§42).** `MaterialIssueService` memposting satu baris
 *   per item, semuanya tanpa `document_item_id`.
 * - **`REVERSAL` pada surat jalan draft** yang disunting berulang
 *   (`DeliveryProduct::update()`).
 *
 * Hari ini ketiganya kebetulan lolos dari kunci di atas karena
 * `document_item_id`-nya NULL, dan PostgreSQL menganggap NULL selalu berbeda.
 * Tetapi bergantung pada itu rapuh: begitu salah satu jalur mulai mengisi
 * `document_item_id` — hal yang wajar dilakukan demi §63 — mutasi yang sah akan
 * mulai ditolak, dan yang patah adalah revisi QC.
 *
 * Karena itu cakupannya dibatasi lewat DAFTAR JENIS, bukan lewat kebetulan NULL:
 * hanya jenis yang memang terjadi sekali per baris dokumen yang dijaga.
 */
final class AddReceiptOnceIndex extends Migration
{
    private const INDEX = 'uq_im_document_line_once';

    /**
     * Jenis mutasi yang terjadi TEPAT SEKALI per baris dokumen.
     *
     * Ketiganya hanya diposting dari jalur konfirmasi, dan konfirmasi kini
     * dijaga `DocumentFinalityService::claimFinal()` sehingga hanya berhasil
     * sekali. Index ini lapis keduanya, di tempat yang tidak dapat dilewati.
     */
    private const ONCE_PER_LINE = [
        'MATERIAL_RECEIPT',       // stok subcon bertambah saat GR (§37)
        'MATERIAL_DELIVERY_OUT',  // gudang IRC berkurang, sisi lain dari GR itu
        'FG_RECEIPT_IRC',         // IRC menerima barang jadi (§56)
    ];

    public function up(): void
    {
        $types = implode(', ', array_map(
            static fn (string $t): string => "'{$t}'",
            self::ONCE_PER_LINE,
        ));

        // Baris ganda yang mungkin sudah terlanjur ada TIDAK dihapus di sini.
        // Menghapus mutasi berarti mengubah saldo, dan §144 melarang perbaikan
        // diam-diam atas data yang belum diperiksa manusia. Bila migration ini
        // gagal karena data lama, itu memang laporan yang perlu dibaca — lalu
        // diselesaikan lewat mutasi lawan (§66), bukan dengan menghapus.
        $this->db->query(
            'CREATE UNIQUE INDEX IF NOT EXISTS ' . self::INDEX . '
             ON inventory_movements
                (document_type, document_id, document_item_id, movement_type, stock_condition, subcon_id)
             WHERE document_item_id IS NOT NULL
               AND movement_type IN (' . $types . ')'
        );
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS ' . self::INDEX);
    }
}
