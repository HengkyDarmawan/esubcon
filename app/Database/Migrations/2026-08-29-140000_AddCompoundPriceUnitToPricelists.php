<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Satuan untuk harga compound (AUDIT_AND_REFACTOR.md §11, §137).
 *
 * `pricelists` menyimpan DUA harga yang berbeda, dan §11 memisahkannya dengan
 * tegas:
 *
 *   - `price` — "Harga Compd", biaya bahan baku. Dipakai HANYA untuk menyusun
 *     `harga_material_pcs_incld_waste_5`.
 *   - `grand_total_price_per_pcs` — harga yang disepakati. Inilah yang dibaca
 *     `AbstractTransactionService` sebagai harga PO material, sehingga inilah
 *     PRICING UNIT dalam pengertian §11/§12.
 *
 * Migration 2026-08-29-130000 menambahkan `pricing_unit_id`, yang menjawab
 * satuan harga kedua. Satuan harga PERTAMA belum punya rumahnya, padahal
 * rumus biaya material membaginya dengan 1000 secara hardcode — asumsi diam-diam
 * bahwa harga compound selalu per kilogram dan berat selalu gram (§137).
 *
 * Kolom ini yang membuat asumsi itu dapat dinyatakan, sehingga dapat pula
 * dibantah oleh data.
 */
final class AddCompoundPriceUnitToPricelists extends Migration
{
    public function up(): void
    {
        if ($this->db->fieldExists('compound_unit_id', 'pricelists')) {
            return;
        }

        $this->forge->addColumn('pricelists', [
            'compound_unit_id' => ['type' => 'INT', 'null' => true],
        ]);

        $this->db->query(
            'ALTER TABLE pricelists ADD CONSTRAINT pricelists_compound_unit_id_foreign
             FOREIGN KEY (compound_unit_id) REFERENCES units(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE pricelists DROP CONSTRAINT IF EXISTS pricelists_compound_unit_id_foreign');

        if ($this->db->fieldExists('compound_unit_id', 'pricelists')) {
            $this->forge->dropColumn('pricelists', 'compound_unit_id');
        }
    }
}
