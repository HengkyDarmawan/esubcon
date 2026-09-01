<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class HideMenusAndReorganizeSidebar extends Migration
{
    /** Menu IDs yang di-hide dari sidebar */
    private array $hiddenMenuIds = [4, 5, 7, 11, 12, 18, 37];

    public function up()
    {
        // Fresh install (DB kosong) → seeder yang mengisi data menu final; lewati migrasi data ini.
        if ($this->db->table('menus')->countAllResults() === 0) {
            return;
        }

        // a. Hide / show menu via is_active
        $this->db->table('menus')->whereIn('id', $this->hiddenMenuIds)->update(['is_active' => false]);
        $this->db->table('menus')->whereNotIn('id', $this->hiddenMenuIds)->update(['is_active' => true]);

        // b. Rename + reorder kategori
        $this->db->table('menu_categories')->where('id', 3)->update(['name' => 'Transaksi', 'order' => 1]);
        $this->db->table('menu_categories')->where('id', 2)->update(['name' => 'Master Data', 'order' => 2]);
        $this->db->table('menu_categories')->where('id', 4)->update(['name' => 'Pengaturan', 'order' => 3]);

        // c. Susun ulang menu_category_details untuk 21 menu kept
        $this->db->table('menu_category_details')->truncate();

        $layout = [
            // Transaksi (cat 3)
            3 => [1, 2, 38, 30, 39, 31, 16, 29, 32],
            // Master Data (cat 2)
            2 => [34, 35, 36, 10, 9, 17, 40],
            // Pengaturan (cat 4)
            4 => [3, 6, 8, 14, 33],
        ];

        $rows = [];
        foreach ($layout as $categoryId => $menuIds) {
            $order = 1;
            foreach ($menuIds as $menuId) {
                $rows[] = [
                    'menu_category_id' => $categoryId,
                    'menu_id'          => $menuId,
                    'order'            => $order++,
                ];
            }
        }
        $this->db->table('menu_category_details')->insertBatch($rows);

        // Reset sequence supaya insert berikutnya lanjut dari max id
        $this->db->query("SELECT setval(pg_get_serial_sequence('public.menu_category_details','id'), COALESCE((SELECT MAX(id) FROM public.menu_category_details), 1))");
    }

    public function down()
    {
        // Revert hide — tampilkan semua menu lagi
        $this->db->table('menus')->update(['is_active' => true]);
    }
}
