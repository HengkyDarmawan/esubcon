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
 * NAMA peran sengaja mempertahankan istilah lama. `app/Views/dashboards/index.php`
 * masih mencocokkan string secara langsung:
 *
 *     if (session()->get('role') == 'penjahit')      // baris 172, 626
 *     if (session()->get('role') == 'admin')         // baris 23, 426
 *     'admin_checkup2' / 'admin_checkup3'            // baris 125, 502
 *
 * Mengganti nama peran akan membuat blok-blok itu diam-diam kosong. `role_type`
 * memikul makna sebenarnya sampai view ikut dipindahkan ke CompanyScopeService.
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
        'admin'          => CompanyScopeService::ROLE_SUPER_ADMIN,
        'principal'      => CompanyScopeService::ROLE_PRINCIPAL,
        'penjahit'       => CompanyScopeService::ROLE_SUBCON,
        'admin_checkup2' => CompanyScopeService::ROLE_QC,
        'admin_checkup3' => CompanyScopeService::ROLE_QC,
    ];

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
    }
}
