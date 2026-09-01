<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menyamakan satuan qty kirim dan qty terima
 * (AUDIT_AND_REFACTOR.md §10, §25, §116 — temuan audit C-02).
 *
 * `delivery_material_details` menyimpan dua kuantitas dalam DUA SATUAN BERBEDA:
 *
 *     qty          -> satuan kirim (unit1 pada baris PO, mis. KG)
 *     qty_received -> satuan dasar gudang (mis. GRAM)
 *
 * Akibatnya §25 tidak dapat dipenuhi sama sekali. Rumus yang dimintanya —
 *
 *     Variance = Shipped - Received
 *
 * — menghasilkan angka tak bermakna. Pada data yang ada:
 *
 *     kirim 200 (KG), terima 200000 (GRAM)
 *
 * adalah kuantitas yang SAMA, tetapi terbaca sebagai kelebihan 199.800.
 * Sebaliknya, baris `kirim 400 / terima 350` memang kekurangan 50 — dan tidak
 * ada satu pun tempat di sistem yang mencatatnya.
 *
 * §10 meminta transaksi menyimpan kuantitasnya dalam satuan transaksi DAN
 * satuan dasar. Kolom ini melengkapi sisi kirim, sehingga selisihnya dapat
 * dihitung antar besaran yang sebanding.
 *
 * Backfill sengaja SANGAT konservatif — lihat catatan di `backfill()`. Baris
 * lama tidak menyatakan satuan kirimnya, jadi dibiarkan NULL dan dilaporkan
 * sebagai "belum dapat dihitung", bukan diisi angka tebakan (§149).
 */
final class AddBaseQtyToDeliveryMaterialDetails extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('delivery_material_details', [
            'qty_base'     => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'base_unit_id' => ['type' => 'INT', 'null' => true],
        ]);

        $this->db->query(
            'ALTER TABLE delivery_material_details ADD CONSTRAINT dmd_base_unit_id_foreign
             FOREIGN KEY (base_unit_id) REFERENCES units(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );

        $this->db->query(
            'ALTER TABLE delivery_material_details ADD CONSTRAINT chk_dmd_qty_base_nonneg
             CHECK (qty_base IS NULL OR qty_base >= 0)'
        );

        $this->backfill();
    }

    /**
     * Isi satuan dasar, dan `qty_base` HANYA bila satuannya dinyatakan barisnya
     * sendiri.
     *
     * Percobaan pertama menyimpulkan satuan kirim dari `material_order_details.unit1`,
     * dan itu KELIRU: `delivery_material_details.qty` tidak selalu berasal dari
     * baris PO. Alur form `DeliveryMaterial::create()` mengisinya dengan angka
     * yang diketik operator dalam satuan tampilan, yang bisa berbeda. Pada data
     * yang ada, dua baris berisi `qty = 200` sementara baris PO-nya
     * `quantity_ordered = 200000 gram` — menganggapnya gram membuat kekurangan
     * penerimaan hampir seluruhnya menghilang.
     *
     * Karena `unit_id` dan `unit_display_id` pada baris lama seluruhnya NULL,
     * satuan kirimnya memang TIDAK DIKETAHUI. §149 melarang menebaknya: yang
     * dipertaruhkan adalah selisih penerimaan, dan selisih itulah yang
     * menentukan sisa kewajiban IRC (§26).
     *
     * Jadi baris lama dibiarkan NULL dan dilaporkan sebagai "belum dapat
     * dihitung" oleh `spark material:outstanding`, bukan diisi angka karangan.
     * Baris baru mengisinya sendiri saat surat jalan dibuat.
     */
    private function backfill(): void
    {
        // Satuan dasar selalu dapat ditentukan tanpa menebak: satuan gudang produknya.
        $this->db->query(
            'UPDATE delivery_material_details dmd
                SET base_unit_id = mp.unit_id
               FROM main_product_details mpd
               JOIN main_products mp ON mp.id = mpd.main_product_id
              WHERE mpd.id = dmd.material_id
                AND dmd.base_unit_id IS NULL'
        );

        // Satu-satunya kasus yang pasti: baris menyatakan satuannya sendiri DAN
        // satuan itu sama dengan satuan gudang.
        $this->db->query(
            'UPDATE delivery_material_details
                SET qty_base = qty
              WHERE qty_base IS NULL
                AND unit_id IS NOT NULL
                AND unit_id = base_unit_id'
        );

        $unresolved = (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM delivery_material_details WHERE qty_base IS NULL'
        )->getRowArray()['c'];

        log_message(
            'warning',
            "[Delivery] {$unresolved} baris surat jalan material tidak menyatakan satuan kirimnya, "
            . 'sehingga selisih penerimaannya belum dapat dihitung (§25, §149).'
        );
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE delivery_material_details DROP CONSTRAINT IF EXISTS chk_dmd_qty_base_nonneg');
        $this->db->query('ALTER TABLE delivery_material_details DROP CONSTRAINT IF EXISTS dmd_base_unit_id_foreign');

        foreach (['qty_base', 'base_unit_id'] as $column) {
            if ($this->db->fieldExists($column, 'delivery_material_details')) {
                $this->forge->dropColumn('delivery_material_details', $column);
            }
        }
    }
}
