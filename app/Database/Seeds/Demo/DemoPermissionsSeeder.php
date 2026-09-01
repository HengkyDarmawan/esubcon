<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Katalog permission — daftar hak yang BOLEH diberikan, bukan pemberiannya.
 * Pemberian ke peran ada di DemoRolePermissionsSeeder.
 *
 * Satu baris = satu pasangan (`menus.code`, `permissions.name`), persis bentuk
 * yang dicek `user_permission()` dan dirujuk route sebagai
 * `'filter' => 'permission:transactions.view'`. Nama yang sah dibatasi
 * `permission_options()` (app/Helpers/permission_helper.php:5-26).
 *
 * Seperti DemoMenusSeeder, ini memakai kunci alami alih-alih id eksplisit ala
 * `PermissionsSeeder` dump — sebab migration `2026-08-29-270000` sudah lebih dulu
 * menyisipkan permission `material_requests`, sehingga id 1..144 tidak lagi bebas.
 *
 * Isinya sama dengan katalog 144 permission di dump, ditambah dua yang lahir dari
 * migration: `checkups.process2` (2026-06-30-000003) dan `material_requests.*`
 * (2026-08-29-270000).
 */
final class DemoPermissionsSeeder extends Seeder
{
    use DemoSeedTrait;

    /** kode menu => nama permission yang tersedia untuk menu itu */
    private const CATALOG = [
        'dashboard'            => ['view'],
        'transactions'         => ['view', 'create', 'edit', 'delete', 'export', 'material', 'approve', 'force_delete'],
        'transaction_material' => ['view', 'create', 'edit', 'delete', 'material', 'export', 'approve', 'force_delete'],
        'deliveryproducts'     => ['view', 'create', 'edit', 'delete', 'process'],
        'deliverymaterials'    => ['view', 'create', 'edit', 'delete', 'process'],
        'retur'                => ['view', 'create', 'edit', 'delete', 'process', 'approve'],
        'schedules'            => ['view'],

        // `process2` menaikkan status 1 -> 2 (QC tahap 2) dan `process` menaikkan
        // 2 -> 3 (QC tahap 3); lihat app/Views/dashboards/checkup.php:177 dan 215.
        'checkups'             => ['view', 'create', 'edit', 'delete', 'process', 'process2'],

        'reports'              => ['view'],
        'loghistory'           => ['view'],

        'mainproduct'          => ['view', 'create', 'edit', 'delete', 'import', 'manage', 'force_delete', 'restore'],
        'mainbom'              => ['view', 'create', 'edit', 'delete', 'import', 'manage', 'force_delete', 'restore'],
        'mainpricelist'        => ['view', 'create', 'edit', 'delete', 'import', 'manage', 'force_delete', 'restore'],
        'mainpricelistservice' => ['view', 'create', 'edit', 'delete', 'import', 'manage'],
        'products'             => ['view', 'create', 'edit', 'delete', 'process', 'import'],
        'materials'            => ['view', 'create', 'edit', 'delete', 'import'],
        'pricelists'           => ['view', 'create', 'edit', 'delete', 'import'],
        'services'             => ['view', 'create', 'edit', 'delete'],
        'master_checkups'      => ['view', 'create', 'edit', 'delete'],
        'subcons'              => ['view', 'create', 'edit', 'delete', 'process', 'force_delete', 'restore'],
        'units'                => ['view', 'create', 'edit', 'delete', 'process', 'force_delete', 'restore'],
        'machines'             => ['view', 'create', 'edit', 'delete', 'force_delete', 'restore'],
        'employees'            => ['view', 'create', 'edit', 'delete'],

        'users'                => ['view', 'create', 'edit', 'delete', 'force_delete', 'restore'],
        'roles'                => ['view', 'create', 'edit', 'delete', 'force_delete', 'restore'],
        'permissions'          => ['view', 'process'],
        'menu'                 => ['view', 'create', 'edit', 'delete', 'process'],
        'menucategories'       => ['view', 'create', 'edit', 'delete', 'process', 'manage'],

        // Dibuat migration 2026-08-29-270000; disebut ulang di sini karena
        // route material_requests.* menyaring dengan permission ini.
        'material_requests'    => ['view', 'create', 'edit', 'approve'],
    ];

    public function run(): void
    {
        $now = $this->now();

        foreach (self::CATALOG as $menuCode => $names) {
            $menuId = $this->idOf('menus', ['code' => $menuCode]);

            foreach ($names as $name) {
                $this->upsert(
                    'permissions',
                    ['menu_id' => $menuId, 'name' => $name],
                    ['created_at' => $now, 'updated_at' => $now],
                );
            }
        }
    }
}
