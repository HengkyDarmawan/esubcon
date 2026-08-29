<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pengeluaran dan pengembalian material produksi
 * (AUDIT_AND_REFACTOR.md §42, §43, §44, §80).
 *
 * §42 memisahkan dua hal yang sekarang disamakan:
 *
 *     BOM      adalah RENCANA
 *     Issue    adalah KEJADIAN
 *
 * Hari ini stok material dipotong otomatis sebesar `BOM x qty produksi`. Itu
 * berarti sistem mencatat rencana sebagai kalau-kalau itu kenyataan: bila
 * operator sebenarnya mengeluarkan 520g padahal BOM meminta 500g, selisih 20g
 * tidak pernah ada di mana pun.
 *
 * §80 menjelaskan bentuk yang benar: BOM dipakai untuk MENGUSULKAN jumlah,
 * lalu operator mengonfirmasi jumlah sebenarnya. Karena itu ada dua kolom
 * bersebelahan di sini — `recommended_qty` dan `issued_qty`.
 *
 * §43 melengkapinya dengan pengembalian, yang saat ini tidak ada sama sekali:
 *
 *     PRODUCTION_ISSUE   -500g
 *     PRODUCTION_RETURN   +20g
 *     Konsumsi bersih    -480g
 *
 * dan menegaskan cara mencatatnya: "Jangan sembunyikan ini dengan menyunting
 * kuantitas issue aslinya." Pengembalian adalah dokumen tersendiri.
 *
 * §44 menutup keduanya: konsumsi TIDAK BOLEH dihitung dari jumlah barang jadi.
 * 10 pcs yang di-reject tetap sudah memakan bahan.
 *
 * Kedua tabel ini bersifat aditif. Alur pemotongan otomatis yang berjalan tetap
 * ada sebagai cadangan; begitu sebuah checkup punya dokumen issue, jalur
 * otomatisnya berhenti untuk checkup itu — pola dual-read yang diminta §96.
 */
final class CreateMaterialIssuesAndReturns extends Migration
{
    public function up(): void
    {
        $this->createIssues();
        $this->createIssueItems();
        $this->createReturns();
        $this->createReturnItems();
    }

    private function createIssues(): void
    {
        $this->forge->addField([
            'id'   => ['type' => 'SERIAL'],
            'code' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => false],

            'subcon_id' => ['type' => 'INT', 'null' => false],
            // Produksi yang menjadi tujuan pengeluaran (§40, §42).
            'checkup_id'     => ['type' => 'INT', 'null' => true],
            'transaction_id' => ['type' => 'INT', 'null' => true],

            'issue_date' => ['type' => 'DATE', 'null' => false],
            'note'       => ['type' => 'TEXT', 'null' => true],

            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('material_issues', true);

        foreach ([
            ['subcon_id', 'subcons', 'RESTRICT'],
            ['checkup_id', 'checkups', 'RESTRICT'],
            ['transaction_id', 'transactions', 'RESTRICT'],
        ] as [$column, $table, $onDelete]) {
            $this->db->query(
                "ALTER TABLE material_issues ADD CONSTRAINT mi_{$column}_foreign
                 FOREIGN KEY ({$column}) REFERENCES {$table}(id)
                 ON DELETE {$onDelete} ON UPDATE CASCADE"
            );
        }

        $this->db->query('CREATE UNIQUE INDEX uq_mi_code ON material_issues (code)');
        $this->db->query('CREATE INDEX idx_mi_checkup ON material_issues (checkup_id)');
        $this->db->query('CREATE INDEX idx_mi_subcon_date ON material_issues (subcon_id, issue_date)');
    }

    private function createIssueItems(): void
    {
        $this->forge->addField([
            'id'                => ['type' => 'SERIAL'],
            'material_issue_id' => ['type' => 'INT', 'null' => false],
            'material_id'       => ['type' => 'INT', 'null' => false],

            // §80: BOM mengusulkan, operator mengonfirmasi. Keduanya disimpan
            // supaya selisih antara rencana dan kejadian dapat dianalisis (§93).
            'recommended_qty' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],
            'issued_qty'      => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false],

            'base_unit_id' => ['type' => 'INT', 'null' => true],
            // Alasan bila jumlah sebenarnya berbeda dari usulan (§42).
            'variance_reason' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'note'            => ['type' => 'TEXT', 'null' => true],

            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('material_issue_items', true);

        $this->db->query(
            'ALTER TABLE material_issue_items ADD CONSTRAINT mii_issue_id_foreign
             FOREIGN KEY (material_issue_id) REFERENCES material_issues(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_issue_items ADD CONSTRAINT mii_material_id_foreign
             FOREIGN KEY (material_id) REFERENCES main_product_details(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_issue_items ADD CONSTRAINT chk_mii_qty
             CHECK (issued_qty > 0 AND (recommended_qty IS NULL OR recommended_qty >= 0))'
        );
        $this->db->query(
            'CREATE UNIQUE INDEX uq_mii_material ON material_issue_items (material_issue_id, material_id)'
        );
    }

    private function createReturns(): void
    {
        $this->forge->addField([
            'id'   => ['type' => 'SERIAL'],
            'code' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => false],

            'subcon_id' => ['type' => 'INT', 'null' => false],
            // §43: pengembalian selalu merujuk pengeluarannya, sehingga
            // "tidak boleh mengembalikan lebih dari yang dikeluarkan" dapat
            // benar-benar diperiksa.
            'material_issue_id' => ['type' => 'INT', 'null' => false],

            'return_date' => ['type' => 'DATE', 'null' => false],
            'note'        => ['type' => 'TEXT', 'null' => true],

            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('material_returns', true);

        $this->db->query(
            'ALTER TABLE material_returns ADD CONSTRAINT mrt_subcon_id_foreign
             FOREIGN KEY (subcon_id) REFERENCES subcons(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_returns ADD CONSTRAINT mrt_issue_id_foreign
             FOREIGN KEY (material_issue_id) REFERENCES material_issues(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );

        $this->db->query('CREATE UNIQUE INDEX uq_mrt_code ON material_returns (code)');
        $this->db->query('CREATE INDEX idx_mrt_issue ON material_returns (material_issue_id)');
    }

    private function createReturnItems(): void
    {
        $this->forge->addField([
            'id'                 => ['type' => 'SERIAL'],
            'material_return_id' => ['type' => 'INT', 'null' => false],
            'material_id'        => ['type' => 'INT', 'null' => false],
            'returned_qty'       => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false],
            'base_unit_id'       => ['type' => 'INT', 'null' => true],
            'note'               => ['type' => 'TEXT', 'null' => true],
            'created_at'         => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'         => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('material_return_items', true);

        $this->db->query(
            'ALTER TABLE material_return_items ADD CONSTRAINT mri_return_id_foreign
             FOREIGN KEY (material_return_id) REFERENCES material_returns(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_return_items ADD CONSTRAINT mri_material_id_foreign
             FOREIGN KEY (material_id) REFERENCES main_product_details(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_return_items ADD CONSTRAINT chk_mri_qty CHECK (returned_qty > 0)'
        );
        $this->db->query(
            'CREATE UNIQUE INDEX uq_mri_material ON material_return_items (material_return_id, material_id)'
        );
    }

    public function down(): void
    {
        $this->forge->dropTable('material_return_items', true);
        $this->forge->dropTable('material_returns', true);
        $this->forge->dropTable('material_issue_items', true);
        $this->forge->dropTable('material_issues', true);
    }
}
