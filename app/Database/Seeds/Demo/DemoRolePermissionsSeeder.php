<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Support\AccessMapInstaller;
use CodeIgniter\Database\Seeder;

/**
 * Hibah izin per kedudukan — dari `Config\AccessMap::$grants`
 * (AUDIT_AND_REFACTOR.md §4).
 *
 * ---------------------------------------------------------------------------
 * DIKUNCI `role_type`, BUKAN NAMA ROLE
 *
 * Seeder ini dulu memetakan nama role satu per satu: `admin`, `principal`,
 * `penjahit`, `admin_checkup2`, `admin_checkup3`. Nama role adalah data yang
 * dapat diubah lewat layar Roles, sehingga pemetaan seperti itu selalu berumur
 * pendek — dan akibatnya sudah terlihat di `app/Views/dashboards/index.php`,
 * yang bercabang pada `session('role')` dan karenanya tidak punya blok sama
 * sekali untuk `principal` yang lahir belakangan.
 *
 * Peta mengunci ke `roles.role_type`, yang diisi migration
 * `2026-08-29-110000_AddRoleTypeToRoles` dan sudah menjadi dasar
 * `CompanyScopeService`. Role baru bernama apa pun langsung menerima hak yang
 * benar, dan `qc` hasil penggabungan dua role kembar tidak perlu disebut di
 * mana-mana.
 * ---------------------------------------------------------------------------
 * KENAPA HIBAH DUMP LAMA TIDAK DISALIN
 *
 * `RolePermissionsSeeder.php` (dump DB lama) memberi peran QC hak administrasi
 * sistem penuh — `admin_checkup2` memegang `users.create`, `roles.delete`,
 * `menu.edit`; `admin_checkup3` memegang 117 dari 144 izin. Peran `penjahit`
 * pun memegang `mainbom.*` dan `mainpricelist.*`, padahal §4 menempatkan master
 * itu di tangan PRINCIPAL.
 *
 * Menyalinnya akan membuat dataset ini tidak berguna untuk hal yang justru
 * ingin dibuktikan: bahwa QC hanya menjalankan tahap QC (§4) dan subcon tidak
 * dapat menyentuh data perusahaan lain (§5).
 * ---------------------------------------------------------------------------
 *
 * Pemasangnya MENCABUT juga: `role_permissions` tiap role disusun ulang dari
 * nol, sehingga izin yang dibuang dari peta benar-benar hilang — bukan menumpuk
 * dengan sisa hibah sebelumnya. Kunci yang tidak dikenal katalog membuat
 * pemasangnya gagal keras, bukan didiamkan.
 *
 * Butuh `DemoRolesSeeder` (role beserta `role_type`-nya) dan
 * `DemoPermissionsSeeder` sudah jalan.
 */
final class DemoRolePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        (new AccessMapInstaller($this->db))->installGrants();
    }
}
