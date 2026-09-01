<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Menu aplikasi.
 *
 * `menus.code` adalah kunci otorisasi seluruh aplikasi: `user_permission()`
 * (app/Helpers/permission_helper.php:54-62) memecah `'transactions.view'` menjadi
 * kode menu + nama permission, dan ratusan route memakainya sebagai
 * `'filter' => 'permission:transactions.view'`. Isi tabel ini karena itu bukan
 * data hiasan — salah kode berarti layar tidak bisa dibuka siapa pun.
 *
 * ---------------------------------------------------------------------------
 * KENAPA TIDAK MEMAKAI `MenusSeeder` DUMP
 *
 * `MenusSeeder.php` menulis id eksplisit 1..28. Sejak migration
 * `2026-08-29-270000_AddMaterialRequestMenu` ikut menyisipkan menu, tabel `menus`
 * sudah terisi sebelum seeder jalan — dan dump itu langsung bentrok
 * `pk_menus`. Seeder ini memakai `code` sebagai kunci alami sehingga hidup
 * berdampingan dengan menu bikinan migration.
 *
 * Isinya sendiri disalin apa adanya dari dump (termasuk `is_active` hasil
 * `2026-06-17-020000_HideMenusAndReorganizeSidebar`), hanya diungkapkan ulang
 * dengan kunci alami.
 * ---------------------------------------------------------------------------
 */
final class DemoMenusSeeder extends Seeder
{
    use DemoSeedTrait;

    /** [code, name, route, icon, is_active] */
    private const MENUS = [
        ['dashboard',            'Dashboard',              'dashboard.index',                  'fas fa-home',            true],
        ['transactions',         'Transaction',            'dashboard.transactions',           'fas fa-truck',           true],
        ['transaction_material', 'Transaction Material',   'dashboard.transaction_material',   'fas fa-circle',          true],
        ['deliveryproducts',     'Delivery Product',       'dashboard.deliveryproducts',       'fas fa-truck',           true],
        ['deliverymaterials',    'Delivery Material',      'dashboard.deliverymaterials',      'fas fa-car',             true],
        ['retur',                'Retur',                  'dashboard.retur',                  'fas fa-truck',           true],
        ['schedules',            'Schedule',               'dashboard.schedules',              'fas fa-concierge-bell',  true],
        ['checkups',             'Checkups',               'dashboard.checkups',               'fas fa-concierge-bell',  true],
        ['reports',              'Report',                 'reports.index',                    'fas fa-book',            true],

        ['mainproduct',          'Main Product',           'dashboard.main_product',           'fas fa-box',             true],
        ['mainbom',              'Main Bom',               'dashboard.main_bom',               'fas fa-book',            true],
        ['mainpricelist',        'Main Pricelist',         'dashboard.main_pricelist',         'fas fa-circle',          true],
        ['subcons',              'Company',                'dashboard.subcons',                'fas fa-handshake',       true],
        ['units',                'Units',                  'dashboard.units',                  'fas fa-ruler-combined',  true],
        ['machines',             'Machines',               'dashboard.machine',                'fas fa-truck',           true],
        ['master_checkups',      'Master Checkup',         'dashboard.master_checkups',        'fas fa-box',             true],

        ['users',                'Users',                  'dashboard.users',                  'fas fa-users',           true],
        ['roles',                'Roles',                  'dashboard.roles',                  'fas fa-user-shield',     true],
        ['permissions',          'Permissions',            'dashboard.permissions',            'fas fa-user-shield',     true],
        ['menucategories',       'Menu Categories',        'dashboard.menucategories',         'fas fa-sitemap',         true],
        ['loghistory',           'Log History',            'dashboard.loghistory',             'fas fa-box',             true],

        // Disembunyikan dari sidebar oleh 2026-06-17-020000, tetapi permission-nya
        // tetap dipakai route — jadi barisnya tetap harus ada.
        ['services',             'Services',               'dashboard.services',               'fas fa-concierge-bell',  false],
        ['products',             'Products',               'dashboard.products',               'fas fa-box',             false],
        ['materials',            'Materials',              'dashboard.materials',              'fas fa-cubes',           false],
        ['pricelists',           'Pricelists',             'dashboard.pricelists',             'fas fa-tags',            false],
        ['mainpricelistservice', 'Main Pricelist Service', 'dashboard.main_pricelist_service', 'fas fa-circle',          false],
        ['employees',            'Employees',              'dashboard.employee',               'fas fa-users',           false],
        ['menu',                 'Menu',                   'dashboard.menu',                   'fas fa-sitemap',         false],

        // Juga dibuat migration 2026-08-29-270000; disebut ulang di sini supaya
        // susunan menu dataset demo terbaca utuh dalam satu berkas. Karena kunci
        // alaminya `code`, keduanya menghasilkan baris yang sama.
        ['material_requests',    'Permintaan Material',    'material_requests.index',          'fas fa-clipboard-list',  true],
    ];

    public function run(): void
    {
        $now = $this->now();

        foreach (self::MENUS as [$code, $name, $route, $icon, $isActive]) {
            $this->upsert('menus', ['code' => $code], [
                'name'       => $name,
                'route'      => $route,
                'icon'       => $icon,
                'is_active'  => $isActive,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
