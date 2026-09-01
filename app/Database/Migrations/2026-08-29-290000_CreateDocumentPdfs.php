<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\DocumentType;
use CodeIgniter\Database\Migration;

/**
 * Catatan PDF final beserta sidik jarinya
 * (AUDIT_AND_REFACTOR.md §67, §90, §124).
 *
 * Sebagian §67 sudah terpenuhi: ketujuh generator PDF menolak menimpa berkas
 * yang sudah ada — *"Generate once, never overwrite."* Jadi PDF tidak berubah
 * hanya karena diunduh ulang.
 *
 * Yang belum ada sama sekali:
 *
 * 1. **Tidak ada catatan bahwa PDF-nya pernah dibuat.** Kapan, oleh siapa, dari
 *    dokumen mana — semuanya hanya tersirat dari keberadaan berkasnya.
 * 2. **Perubahan berkas tidak dapat dideteksi.** §67 menganjurkan SHA-256
 *    justru untuk itu: berkas di disk dapat diganti, dan tanpa sidik jari tidak
 *    ada satu pun cara mengetahuinya.
 *
 * Yang kedua bukan kekhawatiran teoretis pada dokumen yang dipakai untuk
 * settlement (§27, §82): PDF yang diam-diam diganti akan terlihat sah, dan
 * satu-satunya pembandingnya adalah ingatan orang.
 *
 * §124 bahkan menyebut perintahnya secara harfiah: `documents:verify-hash`.
 *
 * Tabel ini append-only. Setiap penerbitan menambah baris baru, sehingga
 * penerbitan ulang (misalnya setelah revisi) tetap menyisakan sidik jari yang
 * lama — itulah yang membuat perubahannya dapat ditelusuri, bukan sekadar
 * terdeteksi.
 */
final class CreateDocumentPdfs extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],

            // Dokumen sumbernya (§63) — memakai kosakata yang sama dengan
            // rantai referensi, supaya satu dokumen tidak punya dua nama.
            'document_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => false],
            'document_id'   => ['type' => 'INT', 'null' => false],
            'document_code' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],

            // Jenis PDF-nya: satu dokumen dapat punya beberapa (SJ, GR, PO).
            'pdf_kind' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => false],

            'file_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false],
            'file_size' => ['type' => 'INT', 'null' => true],

            // §67: sidik jari isi berkas pada saat diterbitkan.
            'sha256' => ['type' => 'CHAR', 'constraint' => 64, 'null' => false],

            // §67 menyebut "document revision/version" secara khusus.
            'revision' => ['type' => 'INT', 'null' => false, 'default' => 1],

            'generated_by' => ['type' => 'INT', 'null' => true],
            'generated_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('document_pdfs', true);

        $types = implode(', ', array_map(
            static fn (string $t): string => "'{$t}'",
            DocumentType::values(),
        ));
        $this->db->query("ALTER TABLE document_pdfs ADD CONSTRAINT chk_dp_type CHECK (document_type IN ({$types}))");
        $this->db->query('ALTER TABLE document_pdfs ADD CONSTRAINT chk_dp_revision CHECK (revision >= 1)');

        // Sidik jari selalu 64 heksadesimal; apa pun selain itu berarti
        // perhitungannya gagal dan nilainya tidak dapat dipercaya.
        $this->db->query(
            "ALTER TABLE document_pdfs ADD CONSTRAINT chk_dp_sha256 CHECK (sha256 ~ '^[0-9a-f]{64}$')"
        );

        // Satu revisi per (dokumen, jenis PDF) — penerbitan ulang menambah
        // revisi, bukan menimpa barisnya.
        $this->db->query(
            'CREATE UNIQUE INDEX uq_dp_document_revision
             ON document_pdfs (document_type, document_id, pdf_kind, revision)'
        );

        $this->db->query('CREATE INDEX idx_dp_document ON document_pdfs (document_type, document_id)');
        $this->db->query('CREATE INDEX idx_dp_sha256 ON document_pdfs (sha256)');
    }

    public function down(): void
    {
        $this->forge->dropTable('document_pdfs', true);
    }
}
