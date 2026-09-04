<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Support\AccessMapInstaller;
use CodeIgniter\Database\Migration;

/**
 * Terapkan `Config\AccessMap` ke database ini (AUDIT_AND_REFACTOR.md §4, §5).
 *
 * Menyusun `menus`, `permissions`, `menu_categories`, `menu_category_details`,
 * dan `role_permissions` mengikuti peta. Yang berubah pada database yang sudah
 * berjalan:
 *
 *   - **Menu Akuntansi dan PO Jasa akhirnya ada.** `Routes.php` menyaring
 *     `transactionservice.*`, `jurnal_umum.*`, `buku_besar.view`, dan
 *     `jurnal_penutup.*`, tetapi tidak satu pun baris menu/permission-nya
 *     pernah dibuat — `2026-06-30-200000_AssignAkuntansiPermissionsToAdmin`
 *     hanya membagikan yang sudah ada, dan tidak ada yang ada. Akibatnya kedua
 *     layar itu tidak dapat dibuka SIAPA PUN, termasuk superadmin, padahal
 *     datanya terisi.
 *   - **Menu yang menggantung mendapat kategori.** `material_issues`,
 *     `quality_workflows`, dan `audit_logs` dibuat migration tanpa pernah
 *     ditaruh di kategori mana pun, sehingga jatuh ke bagian "Others" di
 *     sidebar.
 *   - **Hibah disusun ulang per `role_type`**, termasuk PENCABUTAN — mis.
 *     `transactions.approve` pada peran penjahit, yang selama ini menampilkan
 *     tombol terbitkan PO Material di sisi penerima kerja.
 *
 * Idempoten: menjalankannya berkali-kali menghasilkan keadaan yang sama. Saat
 * peta berubah kelak, tambahkan migration baru yang isinya sama persis dengan
 * berkas ini — pemasangnya satu, yang berubah hanya petanya.
 */
final class ApplyAccessMap extends Migration
{
    public function up(): void
    {
        $summary = (new AccessMapInstaller($this->db))->install();

        log_message('info', sprintf(
            '[Access] Peta akses dipasang: %d menu, %d izin, %d penempatan kategori, %d hibah.',
            $summary['menus'],
            $summary['permissions'],
            $summary['categories'],
            $summary['grants'],
        ));
    }

    /**
     * Tidak dibalik.
     *
     * Keadaan sebelumnya bukan susunan yang dapat dinyatakan — ia adalah
     * endapan seeder dump lama ditambah tambalan sejumlah migration, dan
     * sebagiannya justru cacat yang berkas ini perbaiki. Memulihkannya berarti
     * memulihkan cacatnya. Yang benar bila peta perlu diubah adalah mengubah
     * `Config\AccessMap` lalu memasangnya lagi.
     */
    public function down(): void
    {
        // sengaja kosong
    }
}
