<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Peran global yang dapat dibaca mesin (AUDIT_AND_REFACTOR.md §4).
 *
 * `roles` hanya menyimpan nama bebas — `admin`, `penjahit`, `admin_checkup2`,
 * `admin_checkup3` — sehingga kode terpaksa mencocokkan string:
 *
 *     if (session()->get('role') == 'penjahit')
 *
 * Mengganti nama peran di master akan diam-diam mengubah perilaku otorisasi,
 * dan menambah peran baru berarti berburu ke setiap pencocokan string.
 *
 * §4 menetapkan empat peran global: SUPER_ADMIN, PRINCIPAL, SUBCON, QC.
 *
 * CATATAN PENTING soal PT IRC: jalur ini SUDAH memodelkan perusahaan induk
 * lewat `subcons.main = 1`, dan `CompanyScopeService` dibangun di atas konsep
 * itu — bukan menambahkan tabel `companies` yang paralel (§149: jangan
 * mengarang perilaku ketiga). `role_type` di sini melengkapi, bukan
 * menggantikan: `main` menjawab "perusahaan mana", `role_type` menjawab
 * "boleh berbuat apa".
 *
 * Backfill dipilih supaya perilaku hari ini tidak berubah:
 *   admin            -> SUPER_ADMIN  (tetap melihat semua, seperti sekarang)
 *   penjahit         -> SUBCON       (tetap dibatasi subcon-nya)
 *   admin_checkup2/3 -> QC           (pengguna QC di subcon masing-masing)
 */
final class AddRoleTypeToRoles extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('role_type', 'roles')) {
            $this->forge->addColumn('roles', [
                'role_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'after'      => 'name',
                ],
            ]);
        }

        $this->db->query(
            "ALTER TABLE roles ADD CONSTRAINT chk_roles_role_type
             CHECK (role_type IS NULL OR role_type IN ('SUPER_ADMIN', 'PRINCIPAL', 'SUBCON', 'QC'))"
        );

        // Backfill dari nama peran yang sudah ada. Peran yang tidak dikenali
        // sengaja dibiarkan NULL — CompanyScopeService memperlakukannya sebagai
        // tidak berhak, bukan menebaknya (§149).
        $this->db->query("UPDATE roles SET role_type = 'SUPER_ADMIN' WHERE lower(name) IN ('admin', 'super admin', 'superadmin')");
        $this->db->query("UPDATE roles SET role_type = 'PRINCIPAL'   WHERE lower(name) IN ('irc', 'principal')");
        $this->db->query("UPDATE roles SET role_type = 'SUBCON'      WHERE lower(name) IN ('penjahit', 'subcon')");
        $this->db->query("UPDATE roles SET role_type = 'QC'          WHERE lower(name) LIKE 'admin_checkup%' OR lower(name) IN ('qc', 'quality control')");
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE roles DROP CONSTRAINT IF EXISTS chk_roles_role_type');

        if ($this->db->fieldExists('role_type', 'roles')) {
            $this->forge->dropColumn('roles', 'role_type');
        }
    }
}
