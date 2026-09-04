<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Services\CompanyScopeService;
use CodeIgniter\Database\Seeder;

/**
 * Peran (AUDIT_AND_REFACTOR.md §4).
 *
 * §4 menetapkan empat role type: SUPER_ADMIN, PRINCIPAL, SUBCON, QC. Kolom
 * `roles.role_type` (migration `2026-08-29-110000`) menyimpannya dengan CHECK
 * `chk_roles_role_type`; nilai NULL diperlakukan `CompanyScopeService::resolve()`
 * sebagai GUEST alias tidak berhak, jadi ia WAJIB diisi.
 *
 * `role_type` inilah yang memikul makna — bukan namanya. `Config\AccessMap`
 * mengunci hibah izin ke sana, dan `Dashboard::index()` memilih blok
 * dashboardnya dari sana. Mengganti nama peran karena itu tidak lagi
 * membahayakan apa pun, berbeda dari sebelumnya ketika view mencocokkan
 * `session('role')` sebagai string dan role bernama baru diam-diam kehilangan
 * halamannya.
 *
 * ---------------------------------------------------------------------------
 * SATU PERAN QC, BUKAN DUA
 *
 * `admin_checkup2` dan `admin_checkup3` dulu membedakan tahap QC lewat nama:
 * yang satu memegang `checkups.process2` (tahap 1->2), yang lain
 * `checkups.process` (tahap 2->3). Pembedaan itu tidak dapat menampung alur
 * yang tahapnya lebih dari tiga — dan §45 justru menyatakan jumlah tahap
 * berbeda-beda per perusahaan.
 *
 * Tahap kini ditentukan PENUGASAN (`quality_workflow_step_users`), sesuai
 * bunyi §4: "can only perform QC stages assigned to their user/employee/company
 * configuration". Yang tersisa pada peran hanyalah "orang ini bertugas QC",
 * dan untuk itu satu peran sudah cukup. Migration
 * `2026-09-04-010000_MergeQcRoles` memindahkan pengguna role lama ke sini.
 * ---------------------------------------------------------------------------
 *
 * `principal` adalah peran BARU: sebelum ini tidak ada satu pun baris yang cocok
 * dengan pemetaan PRINCIPAL di migration, sehingga pengguna operasional PT IRC
 * tidak pernah bisa diwakili.
 */
final class DemoRolesSeeder extends Seeder
{
    use DemoSeedTrait;

    /** name => role_type */
    public const ROLES = [
        'admin'     => CompanyScopeService::ROLE_SUPER_ADMIN,
        'principal' => CompanyScopeService::ROLE_PRINCIPAL,
        'penjahit'  => CompanyScopeService::ROLE_SUBCON,
        'qc'        => CompanyScopeService::ROLE_QC,
    ];

    /**
     * Peran kembar yang digantikan `qc`.
     *
     * Disebut di sini supaya dataset demo mencapai bentuk yang sama dengan
     * database yang dimigrasikan: keduanya ditandai terhapus, bukan dibiarkan
     * hidup sebagai pilihan yang menyesatkan saat membuat pengguna baru.
     */
    private const RETIRED = ['admin_checkup2', 'admin_checkup3'];

    public function run(): void
    {
        $now = $this->now();

        foreach (self::ROLES as $name => $roleType) {
            $this->upsert('roles', ['name' => $name], [
                'role_type'  => $roleType,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);
        }

        // Hanya menandai yang KEBETULAN ada — pada database bersih, keduanya
        // memang tidak pernah dibuat. Tidak dihapus keras: `log_histories` dan
        // `audit_logs` menyebutnya, dan §64 melarang penghapusan yang memutus
        // jejak.
        $this->db->table('roles')
            ->whereIn('name', self::RETIRED)
            ->where('deleted_at', null)
            ->update(['deleted_at' => $now, 'updated_at' => $now]);
    }
}
