<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pengaman idempotensi: cegah baris detail material ganda untuk kombinasi
 * (material_order_id, product_id, material_id) yang sama. Aturan bisnis = satu baris
 * per (FG + material), sehingga kombinasi ini wajib unik. Index ini menjadi sabuk
 * pengaman saat Generate PO Material di-submit ganda / proses gagal di tengah jalan.
 *
 * Postgres mendukung partial unique index, jadi keunikan hanya dipaksakan pada baris
 * auto (is_manual NULL/false). Baris manual (Others Material) boleh duplikat.
 */
class AddUniqueIndexToMaterialOrderDetails extends Migration
{
    private string $indexName = 'uq_mod_order_product_material';

    public function up(): void
    {
        // 1) Bersihkan baris auto duplikat (sisakan id terkecil per kombinasi).
        $this->db->query(
            'DELETE FROM material_order_details a
             USING material_order_details b
             WHERE a.material_order_id = b.material_order_id
               AND a.product_id        = b.product_id
               AND a.material_id        = b.material_id
               AND a.id > b.id
               AND (a.is_manual IS NULL OR a.is_manual = false)
               AND (b.is_manual IS NULL OR b.is_manual = false)'
        );

        // 2) Pasang partial unique index (idempotent via IF NOT EXISTS).
        $this->db->query(
            'CREATE UNIQUE INDEX IF NOT EXISTS ' . $this->indexName . '
             ON material_order_details (material_order_id, product_id, material_id)
             WHERE (is_manual IS NULL OR is_manual = false)'
        );
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS ' . $this->indexName);
    }
}
