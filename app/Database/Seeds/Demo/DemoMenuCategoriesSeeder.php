<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Support\AccessMapInstaller;
use CodeIgniter\Database\Seeder;

/**
 * Pengelompokan menu di sidebar — dari `Config\AccessMap`.
 *
 * Kategorinya `AccessMap::$categories` beserta urutannya; isi tiap kategori
 * diturunkan dari kolom `category` pada `AccessMap::$menus`, mengikuti urutan
 * barisnya. Jadi memindahkan satu baris di peta sudah cukup untuk mengubah
 * urutan sidebar, dan tidak ada daftar kedua yang bisa ketinggalan.
 *
 * Tiga menu yang sebelumnya menggantung kini punya tempat: `material_issues`
 * dan `audit_logs` dibuat migration `2026-08-29-*` dan `quality_workflows`
 * oleh `2026-08-30-200000`, tetapi tidak satu pun pernah ditaruh di kategori
 * mana pun — sehingga ketiganya jatuh ke bagian "Others"
 * (`app/Views/layouts/dashboard_sidebar.php`).
 *
 * Butuh `DemoMenusSeeder` sudah jalan.
 */
final class DemoMenuCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        (new AccessMapInstaller($this->db))->installCategories();
    }
}
