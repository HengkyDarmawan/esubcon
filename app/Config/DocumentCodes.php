<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Bentuk nomor dokumen, terpusat di satu tempat
 * (AUDIT_AND_REFACTOR.md §62, §105).
 *
 * Sebelumnya setiap model menyusun sendiri prefix, panjang padding, dan format
 * tanggalnya di dalam callback masing-masing. Akibatnya tidak ada satu tempat
 * yang bisa dibaca untuk menjawab "seperti apa nomor dokumen di sistem ini?",
 * dan setiap perubahan format berarti berburu ke enam berkas.
 *
 * §62 mencontohkan pola `SCH-YYYYMM-000001`, tetapi juga menyatakan penamaan
 * yang sudah mapan boleh dipertahankan. Format di bawah karena itu MEMPERTAHANKAN
 * bentuk yang sudah dipakai — yang berubah hanya cara nomor dihasilkan.
 */
class DocumentCodes extends BaseConfig
{
    /**
     * Definisi per jenis dokumen.
     *
     *   prefix    : awalan nomor
     *   period    : format tanggal PHP untuk reset penomoran, null = tidak pernah reset
     *   padding   : jumlah digit urutan
     *   separator : pemisah antar bagian, '' untuk nomor tanpa pemisah
     *
     * @var array<string, array{prefix: string, period: string|null, padding: int, separator: string}>
     */
    public array $types = [
        // DLVMT000001 — surat jalan material
        'delivery_material' => ['prefix' => 'DLVMT', 'period' => null, 'padding' => 6, 'separator' => ''],

        // DLVFG00001 — surat jalan finished good (sengaja 5 digit, mengikuti data yang ada)
        'delivery_product' => ['prefix' => 'DLVFG', 'period' => null, 'padding' => 5, 'separator' => ''],

        // RTR000001 — retur material dari subcon ke IRC
        'retur' => ['prefix' => 'RTR', 'period' => null, 'padding' => 6, 'separator' => ''],

        // RTRFG000001 — retur barang jadi dari IRC ke subcon. Bernomor terpisah
        // karena kedua arah adalah dua jenis dokumen yang berbeda, dan
        // menomorinya bersama membuat urutan salah satunya tampak melompat.
        'retur_fg' => ['prefix' => 'RTRFG', 'period' => null, 'padding' => 6, 'separator' => ''],

        // PO-202608-0001
        'purchase_order' => ['prefix' => 'PO', 'period' => 'Ym', 'padding' => 4, 'separator' => '-'],

        // MO-20260829-0001
        'material_order' => ['prefix' => 'MO', 'period' => 'Ymd', 'padding' => 4, 'separator' => '-'],

        // MR-20260829-0001
        'material_receipt' => ['prefix' => 'MR', 'period' => 'Ymd', 'padding' => 4, 'separator' => '-'],

        // MRQ-202608-000001 — permintaan material dari subcon (§28).
        // Mengikuti pola yang dicontohkan §62, karena jenis dokumen ini memang
        // baru dan belum punya penamaan mapan yang perlu dipertahankan.
        'material_request' => ['prefix' => 'MRQ', 'period' => 'Ym', 'padding' => 6, 'separator' => '-'],

        // MIS-202608-000001 — pengeluaran material ke produksi (§42)
        'material_issue' => ['prefix' => 'MIS', 'period' => 'Ym', 'padding' => 6, 'separator' => '-'],

        // MRT-202608-000001 — pengembalian sisa material (§43)
        'material_return' => ['prefix' => 'MRT', 'period' => 'Ym', 'padding' => 6, 'separator' => '-'],

        // 20260830001 — nomor lot produksi & lot compound (§40, §62).
        //
        // Tanpa prefix dan tanpa pemisah, karena bentuk ini SUDAH dipakai dan
        // §62 membolehkan penamaan mapan dipertahankan — yang berubah hanya
        // cara nomornya dihasilkan. Sebelumnya keduanya dibuat `MAX + 1` di
        // controller, tanpa kunci dan tanpa unique constraint: dua penyimpanan
        // pada hari yang sama menghasilkan lot yang sama, dan lot adalah
        // penanda telusur produksi (§40).
        //
        // Periodenya harian, mengikuti perilaku lama: lot_produksi direset per
        // `date_fix`, lot_compound per `date_use` — dua penghitung terpisah
        // karena keduanya memang menghitung hari yang berbeda.
        'lot_produksi' => ['prefix' => '', 'period' => 'Ymd', 'padding' => 3, 'separator' => ''],
        'lot_compound' => ['prefix' => '', 'period' => 'Ymd', 'padding' => 3, 'separator' => ''],
    ];
}
