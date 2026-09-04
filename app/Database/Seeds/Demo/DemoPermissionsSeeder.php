<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Support\AccessMapInstaller;
use CodeIgniter\Database\Seeder;

/**
 * Katalog izin — daftar hak yang BOLEH diberikan, bukan pemberiannya.
 * Pemberiannya di `DemoRolePermissionsSeeder`.
 *
 * Isinya `Config\AccessMap::$permissions`; lihat docblock `DemoMenusSeeder`
 * untuk alasan daftarnya dipindah ke sana.
 *
 * Satu baris = satu pasangan (`menus.code`, `permissions.name`), persis bentuk
 * yang dicek `user_permission()`. Nama yang sah dibatasi `permission_options()`
 * (app/Helpers/permission_helper.php).
 *
 * Butuh `DemoMenusSeeder` sudah jalan: izin menempel pada `menu_id`.
 */
final class DemoPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        (new AccessMapInstaller($this->db))->installPermissions();
    }
}
