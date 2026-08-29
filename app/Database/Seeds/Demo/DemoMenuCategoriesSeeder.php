<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Pengelompokan menu di sidebar.
 *
 * Susunannya mengikuti hasil `2026-06-17-020000_HideMenusAndReorganizeSidebar`:
 * Transaksi di atas, lalu Master Data, lalu Pengaturan. Urutan menu dalam tiap
 * kategori diambil dari posisinya pada larik di bawah, jadi memindahkan satu
 * baris sudah cukup untuk mengubah urutan sidebar.
 *
 * Sama seperti DemoMenusSeeder, penautan memakai `menus.code` — bukan id — supaya
 * tidak bergantung pada urutan penyisipan.
 *
 * `material_requests` ikut dimasukkan ke Transaksi. Migration
 * `2026-08-29-270000` membuat menu dan permission-nya tetapi tidak pernah
 * menaruhnya di kategori mana pun, sehingga layarnya tidak muncul di sidebar
 * meskipun route `material_requests.*` sudah ada (app/Config/Routes.php:95-110).
 */
final class DemoMenuCategoriesSeeder extends Seeder
{
    use DemoSeedTrait;

    /** nama kategori => [urutan kategori, daftar kode menu sesuai urutannya] */
    private const CATEGORIES = [
        'Transaksi' => [1, [
            'dashboard',
            'transactions',
            'transaction_material',
            'material_requests',
            'deliveryproducts',
            'deliverymaterials',
            'retur',
            'schedules',
            'checkups',
            'reports',
        ]],
        'Master Data' => [2, [
            'mainproduct',
            'mainbom',
            'mainpricelist',
            'subcons',
            'units',
            'machines',
            'master_checkups',
        ]],
        'Pengaturan' => [3, [
            'users',
            'roles',
            'permissions',
            'menucategories',
            'loghistory',
        ]],
    ];

    public function run(): void
    {
        $now = $this->now();

        foreach (self::CATEGORIES as $name => [$categoryOrder, $menuCodes]) {
            $categoryId = $this->upsert('menu_categories', ['name' => $name], [
                'order'      => $categoryOrder,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Susun ulang dari nol supaya urutan benar-benar mengikuti larik di
            // atas, bukan gabungannya dengan penempatan sebelumnya.
            $this->db->table('menu_category_details')
                ->where('menu_category_id', $categoryId)
                ->delete();

            $rows = [];

            foreach (array_values($menuCodes) as $i => $code) {
                $rows[] = [
                    'menu_category_id' => $categoryId,
                    'menu_id'          => $this->idOf('menus', ['code' => $code]),
                    'order'            => $i + 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }

            $this->db->table('menu_category_details')->insertBatch($rows);
        }
    }
}
