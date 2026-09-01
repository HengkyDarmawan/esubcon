<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\DocumentType;
use CodeIgniter\Database\Migration;

/**
 * Rantai referensi dokumen yang dapat bercabang
 * (AUDIT_AND_REFACTOR.md §63, §64, §65, §90, §110).
 *
 * §64 melarang menggantungkan penelusuran pada satu kolom, karena satu dokumen
 * dapat merujuk beberapa dokumen hulu sekaligus. Pada data yang ada, larangan
 * itu sudah terbukti dilanggar dengan akibat yang nyata:
 *
 *     DLVMT000004  transaction_id = NULL, tetapi detailnya menunjuk 3 transaksi
 *     DLVFG00001   transaction_id = NULL, tetapi detailnya menunjuk 4 transaksi
 *
 * Ketika sumbernya lebih dari satu, kolom tunggal itu **di-NULL-kan**. Artinya
 * justru pada dokumen yang paling perlu ditelusuri — surat jalan gabungan —
 * referensi hulunya hilang sepenuhnya, dan layar maupun PDF tidak punya apa pun
 * untuk ditampilkan (§92).
 *
 * Tabel ini menyimpan relasinya secara normal, sehingga satu dokumen boleh
 * punya berapa pun hulu dan hilir.
 *
 * Kode dokumen ikut disnapshot (§90): nomor itulah yang dibaca manusia (§110),
 * dan menyimpannya membuat riwayat tetap terbaca sekalipun dokumen sumbernya
 * kelak diganti nomornya atau dinonaktifkan.
 *
 * Relasi yang sudah tersirat pada kolom lama di-backfill, sehingga penelusuran
 * langsung berguna sejak migration ini dijalankan — bukan menunggu transaksi
 * baru. Kolom lamanya TIDAK dihapus (§146).
 */
final class CreateDocumentReferences extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],

            // Hulu: dokumen yang MENJADI SEBAB.
            'source_document_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => false],
            'source_document_id'   => ['type' => 'INT', 'null' => false],
            'source_document_code' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],

            // Hilir: dokumen yang TERBIT KARENANYA.
            'target_document_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => false],
            'target_document_id'   => ['type' => 'INT', 'null' => false],
            'target_document_code' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],

            'relation_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => false, 'default' => 'derived_from'],
            'note'          => ['type' => 'TEXT', 'null' => true],

            // Append-only seperti ledger: relasi yang keliru dibatalkan dengan
            // menghapus barisnya, bukan dengan menulis ulang sejarahnya.
            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('document_references', true);

        $types = implode(', ', array_map(
            static fn (string $t): string => "'{$t}'",
            DocumentType::values(),
        ));

        foreach (['source', 'target'] as $side) {
            $this->db->query(
                "ALTER TABLE document_references ADD CONSTRAINT chk_dr_{$side}_type
                 CHECK ({$side}_document_type IN ({$types}))"
            );
        }

        // Dokumen tidak dapat menjadi sebab bagi dirinya sendiri.
        $this->db->query(
            'ALTER TABLE document_references ADD CONSTRAINT chk_dr_not_self
             CHECK (NOT (source_document_type = target_document_type
                     AND source_document_id   = target_document_id))'
        );

        // Relasi yang sama tidak perlu dicatat dua kali; ini pula yang membuat
        // pencatatannya idempotent saat dokumen dihitung ulang (§72).
        $this->db->query(
            'CREATE UNIQUE INDEX uq_dr_relation ON document_references
             (source_document_type, source_document_id, target_document_type, target_document_id, relation_type)'
        );

        // §65: penelusuran berjalan dua arah — dari hulu ke hilir dan sebaliknya.
        $this->db->query('CREATE INDEX idx_dr_source ON document_references (source_document_type, source_document_id)');
        $this->db->query('CREATE INDEX idx_dr_target ON document_references (target_document_type, target_document_id)');

        $this->backfill();
    }

    /**
     * Isi relasi yang selama ini hanya tersirat pada kolom FK.
     *
     * Yang penting: relasi diambil dari **baris detail**, bukan dari header.
     * Header-lah yang kehilangan informasinya ketika sumbernya lebih dari satu.
     */
    private function backfill(): void
    {
        $tx = DocumentType::TRANSACTION->value;

        // PO material lahir dari sebuah schedule.
        $this->insertRelations(
            "SELECT '{$tx}', t.id, t.code, '" . DocumentType::MATERIAL_ORDER->value . "', mo.id, mo.order_number
               FROM material_orders mo
               JOIN transactions t ON t.id = mo.purchase_order_id"
        );

        // Surat jalan material: sumbernya dari DETAIL, sehingga surat jalan
        // gabungan mendapat seluruh hulunya, bukan NULL.
        $this->insertRelations(
            "SELECT DISTINCT '{$tx}', t.id, t.code, '" . DocumentType::DELIVERY_MATERIAL->value . "', dm.id, dm.code
               FROM delivery_material_details dmd
               JOIN delivery_materials dm ON dm.id = dmd.delivery_material_id
               JOIN transactions t ON t.id = dmd.transaction_id"
        );

        // Surat jalan FG: idem (§54 memang mengizinkan satu kiriman menggabung
        // beberapa schedule dan beberapa produk).
        $this->insertRelations(
            "SELECT DISTINCT '{$tx}', t.id, t.code, '" . DocumentType::DELIVERY_PRODUCT->value . "', dp.id, dp.code
               FROM delivery_product_details dpd
               JOIN delivery_products dp ON dp.id = dpd.delivery_product_id
               JOIN transactions t ON t.id = dpd.transaction_id"
        );

        // Produksi/QC dijalankan atas sebuah schedule (§40).
        $this->insertRelations(
            "SELECT '{$tx}', t.id, t.code, '" . DocumentType::CHECKUP->value . "', c.id, c.lot_produksi
               FROM checkups c
               JOIN transactions t ON t.id = c.transaction_id"
        );

        // Retur menunjuk schedule dan surat jalan FG-nya.
        $this->insertRelations(
            "SELECT '{$tx}', t.id, t.code, '" . DocumentType::RETUR->value . "', r.id, r.code
               FROM returs r
               JOIN transactions t ON t.id = r.transaction_id"
        );
        $this->insertRelations(
            "SELECT '" . DocumentType::DELIVERY_PRODUCT->value . "', dp.id, dp.code, '" . DocumentType::RETUR->value . "', r.id, r.code
               FROM returs r
               JOIN delivery_products dp ON dp.id = r.delivery_product_id"
        );

        $count = (int) $this->db->query('SELECT COUNT(*) AS c FROM document_references')->getRowArray()['c'];
        log_message('info', "[DocRef] {$count} relasi dokumen di-backfill dari kolom yang sudah ada.");
    }

    private function insertRelations(string $select): void
    {
        $this->db->query(
            'INSERT INTO document_references
                 (source_document_type, source_document_id, source_document_code,
                  target_document_type, target_document_id, target_document_code,
                  relation_type, created_at)
             SELECT src.*, \'derived_from\', NOW() FROM (' . $select . ') AS src
             ON CONFLICT DO NOTHING'
        );
    }

    public function down(): void
    {
        $this->forge->dropTable('document_references', true);
    }
}
