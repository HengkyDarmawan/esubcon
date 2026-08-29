<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\DocumentType;
use CodeIgniter\Database\Migration;

/**
 * Daftarkan jenis dokumen baru pada rantai referensi
 * (AUDIT_AND_REFACTOR.md §64, §85).
 *
 * CHECK constraint di `document_references` disusun dari `DocumentType::values()`
 * pada saat migration port 11 dijalankan. Menambahkan `MATERIAL_REQUEST` ke enum
 * karena itu tidak cukup: database masih menolak nilai itu, dan hubungan
 * MRQ -> MPO yang diminta §34 akan gagal disimpan.
 *
 * Constraint-nya disusun ulang DARI ENUM, bukan ditulis manual, supaya
 * daftarnya tidak dapat berbeda antara kode dan database — pola yang sama
 * dipakai saat menambah jenis mutasi persediaan pada port 6.
 */
final class AddMaterialRequestDocumentType extends Migration
{
    public function up(): void
    {
        $this->rebuildChecks();
    }

    public function down(): void
    {
        // Tidak dapat disempitkan dengan aman: bila sudah ada relasi memakai
        // jenis baru, constraint yang lebih sempit akan gagal — dan menghapus
        // barisnya berarti menghapus jejak penelusuran (§73, §145).
        $this->rebuildChecks();
    }

    private function rebuildChecks(): void
    {
        $types = implode(', ', array_map(
            static fn (string $t): string => "'{$t}'",
            DocumentType::values(),
        ));

        foreach (['source', 'target'] as $side) {
            $this->db->query("ALTER TABLE document_references DROP CONSTRAINT IF EXISTS chk_dr_{$side}_type");
            $this->db->query(
                "ALTER TABLE document_references ADD CONSTRAINT chk_dr_{$side}_type
                 CHECK ({$side}_document_type IN ({$types}))"
            );
        }
    }
}
