<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\DocumentType;
use CodeIgniter\Database\Migration;

/**
 * Daftarkan jenis dokumen pengeluaran & pengembalian material
 * (AUDIT_AND_REFACTOR.md §42, §43, §64, §85).
 *
 * Sama seperti pada port 13: CHECK constraint di `document_references` disusun
 * dari `DocumentType::values()` saat migration-nya dijalankan, sehingga anggota
 * enum yang ditambahkan belakangan masih ditolak database.
 *
 * Ini konsekuensi wajar dari menurunkan constraint dari kode — setiap
 * penambahan jenis dokumen menuntut satu migration pendamping. Constraint-nya
 * selalu disusun ulang DARI enum, bukan ditulis manual, supaya daftarnya tidak
 * dapat berbeda antara kode dan database.
 */
final class AddIssueReturnDocumentTypes extends Migration
{
    public function up(): void
    {
        $this->rebuildChecks();
    }

    public function down(): void
    {
        // Tidak dapat disempitkan dengan aman bila sudah ada relasi memakai
        // jenis baru — menghapusnya berarti menghapus jejak penelusuran (§73).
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
