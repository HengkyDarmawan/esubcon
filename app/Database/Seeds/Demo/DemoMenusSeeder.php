<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Support\AccessMapInstaller;
use CodeIgniter\Database\Seeder;

/**
 * Menu aplikasi — dari `Config\AccessMap`.
 *
 * `menus.code` adalah kunci otorisasi seluruh aplikasi: `user_permission()`
 * memecah `'transactions.view'` menjadi kode menu + nama izin, dan ratusan route
 * memakainya sebagai `'filter' => 'permission:transactions.view'`.
 *
 * ---------------------------------------------------------------------------
 * KENAPA DAFTARNYA TIDAK LAGI DI SINI
 *
 * Seeder ini dulu memegang daftar menunya sendiri, `DemoPermissionsSeeder`
 * memegang katalog izinnya, `DemoMenuCategoriesSeeder` memegang susunan
 * sidebarnya, dan `DemoRolePermissionsSeeder` memegang hibahnya — empat salinan
 * dari satu keputusan yang sama. Menggeser satu menu menuntut tiga di antaranya
 * disunting dengan benar, dan bila tidak, susunannya menyimpang tanpa ada yang
 * memberi tahu.
 *
 * Keempatnya kini membaca `Config\AccessMap` lewat `AccessMapInstaller` — kode
 * yang sama persis dengan yang dipanggil migration
 * `2026-09-04-030000_ApplyAccessMap`. Dataset demo dan database yang sudah
 * berjalan karena itu tidak dapat berselisih.
 *
 * Alasan lama seeder ini ada tetap berlaku: `MenusSeeder` dump menulis id
 * eksplisit 1..28, dan sejak `2026-08-29-270000_AddMaterialRequestMenu` ikut
 * menyisipkan menu, id-id itu bentrok `pk_menus`. Pemasangnya mengunci lewat
 * `code`, sehingga hidup berdampingan dengan baris bikinan migration.
 * ---------------------------------------------------------------------------
 */
final class DemoMenusSeeder extends Seeder
{
    public function run(): void
    {
        (new AccessMapInstaller($this->db))->installMenus();
    }
}
