<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pemisahan diterima-baik dari yang ditolak pada penerimaan MATERIAL
 * (AUDIT_AND_REFACTOR.md §22, §37, §57, §58, §142).
 *
 * Port 15 memisahkan keduanya untuk barang jadi, dan port 25 memberi yang
 * ditolak tempat menyimpan saldonya. Jalur material tidak pernah ikut: seluruh
 * yang diterima subcon dianggap BAIK, apa pun keadaannya.
 *
 * Akibatnya material cacat tidak punya cara dinyatakan sama sekali. Yang
 * tersedia hanya dua jalan, dan keduanya salah:
 *
 *   - mencatatnya sebagai diterima → ia masuk stok siap pakai, lalu dikeluarkan
 *     ke produksi, dan cacatnya baru ketahuan saat barang jadi ditolak;
 *   - mencatatnya sebagai tidak diterima → §37 menghitungnya sebagai kekurangan
 *     kiriman, sehingga IRC tampak masih berutang padahal barangnya sudah
 *     dikirim dan sudah ada di gudang subcon.
 *
 * Kolom di bawah membuat keadaan yang sebenarnya dapat dinyatakan: barangnya
 * DITERIMA (jadi bukan kekurangan kiriman), tetapi TIDAK BAIK (jadi bukan stok
 * siap pakai). Ia masuk KARANTINA — sama seperti barang jadi yang ditolak IRC.
 *
 * §142 dipegang: `qty_received` TIDAK berubah artinya. Ia tetap berarti "yang
 * diterima fisik", dan seluruh perhitungan selisih kirim-terima (§25, §116)
 * tetap benar tanpa disentuh. Yang ditambahkan hanyalah pembagian di dalamnya.
 */
final class AddMaterialAcceptance extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('delivery_material_details', [
            // NULL berarti belum diperiksa — berbeda dari "diperiksa dan
            // seluruhnya baik". Baris lama sengaja tidak dibiarkan NULL, lihat
            // backfill di bawah.
            'qty_accepted' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'qty_rejected' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'reject_note'  => ['type' => 'TEXT', 'null' => true],
        ]);

        // §102: barang tidak dapat bertambah di dalam pemeriksaan. Dijaga
        // database, bukan hanya oleh controller — invarian yang hanya dijaga
        // kode akan bocor lewat jalur yang belum terjaga.
        $this->db->query('ALTER TABLE delivery_material_details DROP CONSTRAINT IF EXISTS chk_dmd_acceptance');
        $this->db->query(
            'ALTER TABLE delivery_material_details ADD CONSTRAINT chk_dmd_acceptance
             CHECK (
                 (qty_accepted IS NULL AND qty_rejected IS NULL)
                 OR (qty_accepted >= 0 AND qty_rejected >= 0
                     AND qty_accepted + qty_rejected <= qty_received)
             )'
        );

        $this->backfill();
    }

    /**
     * Baris yang sudah ada dianggap seluruhnya diterima baik (§142).
     *
     * Itu bukan tebakan: sampai sekarang tidak ada satu pun jalur yang dapat
     * menyatakan material cacat, sehingga seluruh yang tercatat diterima memang
     * masuk stok siap pakai. Menandainya NULL justru akan berbohong — seolah
     * pemeriksaannya belum pernah dilakukan, padahal keputusannya sudah
     * terlanjur diambil dan stoknya sudah bergerak.
     */
    private function backfill(): void
    {
        $affected = $this->db->query(
            'UPDATE delivery_material_details
                SET qty_accepted = qty_received,
                    qty_rejected = 0
              WHERE qty_accepted IS NULL'
        );

        log_message('info', '[Material] Penerimaan material lama ditandai seluruhnya diterima baik.');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE delivery_material_details DROP CONSTRAINT IF EXISTS chk_dmd_acceptance');
        $this->forge->dropColumn('delivery_material_details', ['qty_accepted', 'qty_rejected', 'reject_note']);
    }
}
