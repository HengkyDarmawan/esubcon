<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Dimensi satuan dan satuan dasar (AUDIT_AND_REFACTOR.md §8, §10).
 *
 * `units` hanya menyimpan `(id, name)`. Akibatnya tidak ada apa pun yang
 * mencegah konversi yang secara fisik mustahil, dan tidak ada cara menyatakan
 * satuan mana yang menjadi acuan penyimpanan stok sebuah item.
 *
 * §8 meminta setiap satuan punya dimensi (WEIGHT / LENGTH / QUANTITY / VOLUME)
 * sehingga KG -> PCS dapat ditolak, dan §10 meminta setiap item punya satuan
 * dasar sebagai acuan ledger.
 *
 * CATATAN PENTING — kenapa TIDAK ada trigger penolak lintas dimensi:
 *
 * Data yang ada memuat konversi `Karung -> kg` (1 : 25). Itu lintas dimensi
 * (QUANTITY -> WEIGHT) tetapi merupakan aturan bisnis yang sah — hanya saja
 * tempatnya keliru: ia berlaku global padahal semestinya melekat pada item
 * tertentu (§9). Menambahkan trigger penolak akan mematikan data yang sedang
 * dipakai.
 *
 * Karena itu migration ini bersifat ADITIF dan tidak membatalkan apa pun:
 *   - dimensi ditambahkan sebagai informasi,
 *   - konversi lintas dimensi yang ada TETAP berfungsi,
 *   - `product_unit_conversions` disediakan sebagai rumah yang benar,
 *   - pemeriksaan dimensi yang ketat diberlakukan pada jalur BARU
 *     (`convertForItem()`), bukan diterapkan surut ke pemanggil lama.
 */
final class CreateUnitDimensions extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------ unit_dimensions
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 20],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('unit_dimensions');

        $this->db->query('ALTER TABLE unit_dimensions ADD CONSTRAINT uq_unit_dimensions_code UNIQUE (code)');

        $now = date('Y-m-d H:i:s');
        $this->db->table('unit_dimensions')->insertBatch([
            ['code' => 'WEIGHT',   'name' => 'Berat',   'created_at' => $now, 'updated_at' => $now],
            ['code' => 'LENGTH',   'name' => 'Panjang', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'QUANTITY', 'name' => 'Jumlah',  'created_at' => $now, 'updated_at' => $now],
            ['code' => 'VOLUME',   'name' => 'Volume',  'created_at' => $now, 'updated_at' => $now],
        ]);

        // --------------------------------------------------------------- units
        $this->forge->addColumn('units', [
            'dimension_id' => ['type' => 'INT', 'null' => true],
            // Satuan dasar dimensinya (gram, cm, pcs, ml). Konversi antar satuan
            // sedimensi dapat dirangkai lewat satuan ini, sehingga master tidak
            // perlu memuat setiap pasangan.
            'is_base' => ['type' => 'BOOLEAN', 'default' => false],
        ]);

        $this->db->query(
            'ALTER TABLE units ADD CONSTRAINT units_dimension_id_foreign
             FOREIGN KEY (dimension_id) REFERENCES unit_dimensions(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query('CREATE INDEX idx_units_dimension ON units (dimension_id)');
        // Tepat satu satuan dasar per dimensi.
        $this->db->query(
            'CREATE UNIQUE INDEX uq_units_single_base_per_dimension
             ON units (dimension_id) WHERE is_base'
        );

        $this->classifyExistingUnits();

        // ----------------------------------------------------- unit_conversions
        // §13: presisi 4 desimal tidak cukup untuk rantai konversi berskala kecil.
        $this->db->query('ALTER TABLE unit_conversions ALTER COLUMN ratio  TYPE NUMERIC(20,6)');
        $this->db->query('ALTER TABLE unit_conversions ALTER COLUMN ratio2 TYPE NUMERIC(20,6)');

        $this->db->query(
            'ALTER TABLE unit_conversions ADD CONSTRAINT chk_unit_conversions_ratio_positive
             CHECK (ratio > 0 AND ratio2 > 0)'
        );
        $this->db->query(
            'ALTER TABLE unit_conversions ADD CONSTRAINT chk_unit_conversions_distinct
             CHECK (unit_id <> unit_id2)'
        );
        // Tanpa ini, dua aturan konversi yang bertentangan dapat hidup
        // berdampingan dan hasilnya bergantung pada urutan baris.
        $this->db->query(
            'ALTER TABLE unit_conversions ADD CONSTRAINT uq_unit_conversions_pair
             UNIQUE (unit_id, unit_id2)'
        );
        $this->db->query('CREATE INDEX idx_unit_conversions_unit  ON unit_conversions (unit_id)');
        $this->db->query('CREATE INDEX idx_unit_conversions_unit2 ON unit_conversions (unit_id2)');

        // ------------------------------------------- product_unit_conversions
        // §9: sebagian konversi bergantung pada itemnya, bukan pada satuannya.
        //     1 Karung = 25 kg berlaku untuk material tertentu, bukan semua.
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'product_id'  => ['type' => 'INT', 'null' => true],
            'material_id' => ['type' => 'INT', 'null' => true],

            'from_unit_id' => ['type' => 'INT'],
            'to_unit_id'   => ['type' => 'INT'],
            // 1 from_unit = factor to_unit
            'factor' => ['type' => 'NUMERIC', 'constraint' => '20,6'],

            // §14: dokumen lama dapat direproduksi dengan aturan yang berlaku
            // pada tanggalnya, bukan aturan terbaru.
            'effective_from' => ['type' => 'DATE', 'null' => true],
            'effective_to'   => ['type' => 'DATE', 'null' => true],

            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('product_unit_conversions');

        foreach ([
            'product_id'   => ['products', 'CASCADE'],
            'material_id'  => ['materials', 'CASCADE'],
            'from_unit_id' => ['units', 'RESTRICT'],
            'to_unit_id'   => ['units', 'RESTRICT'],
        ] as $column => [$table, $onDelete]) {
            $this->db->query(
                "ALTER TABLE product_unit_conversions ADD CONSTRAINT puc_{$column}_foreign
                 FOREIGN KEY ({$column}) REFERENCES {$table}(id)
                 ON DELETE {$onDelete} ON UPDATE CASCADE"
            );
        }

        // §6 belum dikerjakan: `products` dan `materials` masih tabel terpisah,
        // jadi aturan menunjuk salah satu — tepat satu.
        $this->db->query(
            'ALTER TABLE product_unit_conversions ADD CONSTRAINT chk_puc_exactly_one_item
             CHECK ((product_id IS NOT NULL AND material_id IS NULL)
                 OR (product_id IS NULL AND material_id IS NOT NULL))'
        );
        $this->db->query(
            'ALTER TABLE product_unit_conversions ADD CONSTRAINT chk_puc_factor_positive CHECK (factor > 0)'
        );
        $this->db->query(
            'ALTER TABLE product_unit_conversions ADD CONSTRAINT chk_puc_distinct_units
             CHECK (from_unit_id <> to_unit_id)'
        );
        $this->db->query(
            'ALTER TABLE product_unit_conversions ADD CONSTRAINT chk_puc_effective_range
             CHECK (effective_to IS NULL OR effective_from IS NULL OR effective_to >= effective_from)'
        );
        $this->db->query(
            "CREATE UNIQUE INDEX uq_puc_rule ON product_unit_conversions (
                 COALESCE(product_id, 0), COALESCE(material_id, 0),
                 from_unit_id, to_unit_id,
                 COALESCE(effective_from, DATE '0001-01-01')
             )"
        );
        $this->db->query(
            'CREATE INDEX idx_puc_lookup ON product_unit_conversions
             (product_id, material_id, from_unit_id, to_unit_id)'
        );

        // ------------------------------------------- base unit pada item (§10, §11)
        foreach (['products', 'materials'] as $table) {
            $this->forge->addColumn($table, [
                'base_unit_id'    => ['type' => 'INT', 'null' => true],
                'display_unit_id' => ['type' => 'INT', 'null' => true],
            ]);

            foreach (['base_unit_id', 'display_unit_id'] as $column) {
                $this->db->query(
                    "ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$column}_foreign
                     FOREIGN KEY ({$column}) REFERENCES units(id)
                     ON DELETE RESTRICT ON UPDATE CASCADE"
                );
            }

            // Nilai awal mempertahankan perilaku sekarang (§146).
            $this->db->query(
                "UPDATE {$table} SET base_unit_id = unit_id, display_unit_id = unit_id
                  WHERE unit_id IS NOT NULL"
            );

            $this->db->query("CREATE INDEX idx_{$table}_base_unit ON {$table} (base_unit_id)");
        }

        $this->reportCrossDimensionConversions();
    }

    /**
     * Klasifikasi satuan yang ada berdasarkan namanya.
     *
     * Nama yang tidak dikenali sengaja DIBIARKAN tanpa dimensi, bukan ditebak
     * (§149). Satuan tanpa dimensi tetap berfungsi lewat konversi global; yang
     * ditolak hanyalah pemakaiannya di jalur ketat `convertForItem()`.
     */
    private function classifyExistingUnits(): void
    {
        $map = [
            'WEIGHT'   => ['gram' => true, 'g' => true, 'kg' => false, 'kilogram' => false, 'ton' => false, 'mg' => false, 'ons' => false],
            'LENGTH'   => ['cm' => true, 'centimeter' => true, 'mm' => false, 'm' => false, 'meter' => false, 'km' => false, 'inch' => false],
            'QUANTITY' => ['pcs' => true, 'piece' => true, 'pc' => true, 'box' => false, 'dus' => false, 'karton' => false, 'carton' => false, 'roll' => false, 'set' => false, 'lusin' => false, 'karung' => false, 'sak' => false, 'pack' => false],
            'VOLUME'   => ['ml' => true, 'liter' => false, 'l' => false, 'cc' => false],
        ];

        foreach ($map as $dimensionCode => $units) {
            $dimension = $this->db->table('unit_dimensions')
                ->where('code', $dimensionCode)
                ->get()->getFirstRow('array');

            foreach ($units as $unitName => $isBase) {
                $this->db->table('units')
                    ->where('lower(name)', $unitName)
                    ->update(['dimension_id' => $dimension['id'], 'is_base' => $isBase]);
            }
        }
    }

    /**
     * Catat konversi global yang melintasi dimensi.
     *
     * Baris seperti `Karung -> kg` adalah aturan yang sah tetapi berlaku untuk
     * SELURUH item, padahal semestinya melekat pada item tertentu (§9).
     * Dilaporkan ke log agar dapat dipindahkan ke `product_unit_conversions`
     * secara sadar — bukan dihapus diam-diam oleh migration.
     */
    private function reportCrossDimensionConversions(): void
    {
        $rows = $this->db->query(
            "SELECT uc.unit_id, u1.name AS from_name, uc.unit_id2, u2.name AS to_name,
                    uc.ratio, uc.ratio2
               FROM unit_conversions uc
               JOIN units u1 ON u1.id = uc.unit_id
               JOIN units u2 ON u2.id = uc.unit_id2
              WHERE u1.dimension_id IS NOT NULL
                AND u2.dimension_id IS NOT NULL
                AND u1.dimension_id <> u2.dimension_id"
        )->getResultArray();

        foreach ($rows as $row) {
            log_message('warning', sprintf(
                '[UnitDimensions] Konversi global lintas dimensi: %s -> %s (%s : %s). '
                . 'Aturan seperti ini semestinya menjadi konversi khusus item di '
                . 'product_unit_conversions (§9), bukan berlaku untuk seluruh item.',
                $row['from_name'], $row['to_name'], $row['ratio'], $row['ratio2']
            ));
        }
    }

    public function down(): void
    {
        foreach (['products', 'materials'] as $table) {
            $this->db->query("DROP INDEX IF EXISTS idx_{$table}_base_unit");
            foreach (['base_unit_id', 'display_unit_id'] as $column) {
                $this->db->query("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_{$column}_foreign");
            }
            $this->forge->dropColumn($table, 'display_unit_id');
            $this->forge->dropColumn($table, 'base_unit_id');
        }

        $this->forge->dropTable('product_unit_conversions', true);

        $this->db->query('DROP INDEX IF EXISTS idx_unit_conversions_unit2');
        $this->db->query('DROP INDEX IF EXISTS idx_unit_conversions_unit');
        $this->db->query('ALTER TABLE unit_conversions DROP CONSTRAINT IF EXISTS uq_unit_conversions_pair');
        $this->db->query('ALTER TABLE unit_conversions DROP CONSTRAINT IF EXISTS chk_unit_conversions_distinct');
        $this->db->query('ALTER TABLE unit_conversions DROP CONSTRAINT IF EXISTS chk_unit_conversions_ratio_positive');
        $this->db->query('ALTER TABLE unit_conversions ALTER COLUMN ratio  TYPE NUMERIC(10,4)');
        $this->db->query('ALTER TABLE unit_conversions ALTER COLUMN ratio2 TYPE NUMERIC(10,4)');

        $this->db->query('DROP INDEX IF EXISTS uq_units_single_base_per_dimension');
        $this->db->query('DROP INDEX IF EXISTS idx_units_dimension');
        $this->db->query('ALTER TABLE units DROP CONSTRAINT IF EXISTS units_dimension_id_foreign');
        $this->forge->dropColumn('units', 'is_base');
        $this->forge->dropColumn('units', 'dimension_id');

        $this->forge->dropTable('unit_dimensions', true);
    }
}
