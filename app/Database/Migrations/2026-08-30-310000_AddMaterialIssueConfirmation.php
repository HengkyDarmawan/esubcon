<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Konfirmasi operator atas pengeluaran material
 * (AUDIT_AND_REFACTOR.md §42, §96, §117).
 *
 * §42 meminta jumlah yang dipotong dari stok adalah jumlah yang BENAR-BENAR
 * dikeluarkan, dan §117 meminta layar tempat operator menyatakannya. Hari ini
 * dokumen pengeluaran terbit otomatis dari BOM saat produksi dicatat, dengan
 * `issued_qty` disamakan dengan usulannya.
 *
 * Angka itu belum tentu salah — tetapi ia **belum pernah diperiksa siapa pun**,
 * dan dari datanya sendiri tidak ada cara membedakan "kebetulan sama dengan
 * BOM" dari "belum ada yang melihatnya". Dua kolom di bawah membuat perbedaan
 * itu terbaca.
 *
 * `is_auto` sengaja disimpan, bukan disimpulkan dari `checkup_id IS NOT NULL`:
 * dokumen yang dicatat operator juga boleh merujuk produksi, dan menyimpulkan
 * asal dokumen dari kolom yang punya makna lain akan salah pada kejadian yang
 * justru paling perlu dibedakan.
 */
final class AddMaterialIssueConfirmation extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('material_issues', [
            // Terbit otomatis dari BOM, bukan dicatat operator.
            'is_auto' => [
                'type'    => 'BOOLEAN',
                'null'    => false,
                'default' => false,
            ],

            // NULL berarti belum diperiksa — berbeda dari "diperiksa dan ternyata
            // sama dengan usulannya".
            'confirmed_by' => ['type' => 'INT', 'null' => true],
            'confirmed_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);

        // §142: dokumen yang sudah ada tidak ditafsirkan ulang. Yang merujuk
        // sebuah produksi memang lahir dari pemotongan otomatis — itulah
        // satu-satunya jalur yang pernah menerbitkannya sampai sekarang.
        $this->db->query('UPDATE material_issues SET is_auto = TRUE WHERE checkup_id IS NOT NULL');

        $this->db->query(
            'CREATE INDEX IF NOT EXISTS idx_mi_unconfirmed
                 ON material_issues (subcon_id) WHERE confirmed_at IS NULL'
        );
    }

    public function down(): void
    {
        $this->db->query('DROP INDEX IF EXISTS idx_mi_unconfirmed');
        $this->forge->dropColumn('material_issues', ['is_auto', 'confirmed_by', 'confirmed_at']);
    }
}
