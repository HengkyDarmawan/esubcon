<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Database\Seeds\Demo\DemoEmployeesSeeder;
use App\Database\Seeds\Demo\DemoMachinesSeeder;
use App\Database\Seeds\Demo\DemoMenuCategoriesSeeder;
use App\Database\Seeds\Demo\DemoMenusSeeder;
use App\Database\Seeds\Demo\DemoPermissionsSeeder;
use App\Database\Seeds\Demo\DemoRolePermissionsSeeder;
use App\Database\Seeds\Demo\DemoRolesSeeder;
use App\Database\Seeds\Demo\DemoSubconsSeeder;
use App\Database\Seeds\Demo\DemoUnitConversionsSeeder;
use App\Database\Seeds\Demo\DemoUnitsSeeder;
use App\Database\Seeds\Demo\DemoUsersSeeder;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Dataset demo: pengguna lengkap + data master pendukung.
 *
 *     php spark db:seed DemoDataSeeder
 *
 * Dibuat untuk DB yang baru saja `php spark migrate`. Aman dijalankan berulang:
 * setiap seeder demo menyisipkan berdasarkan kunci alami (`subcons.code`,
 * `roles.name`, `units.name`, `users.username`), bukan id, lalu memperbarui bila
 * barisnya sudah ada.
 *
 * ---------------------------------------------------------------------------
 * BEDANYA DENGAN `DatabaseSeeder`
 *
 * `DatabaseSeeder` dan 52 seeder yang dipanggilnya adalah SALINAN MENTAH DB lama,
 * dihasilkan `scripts/generate_seeders.php`. Isinya sudah tidak sejalan dengan
 * hasil Port 1-12: tidak ada peran PRINCIPAL, `admin` justru terikat ke PT IRC,
 * `units` tanpa dimensi maupun satuan dasar, dan hanya lima pengguna.
 *
 * Berkas ini TIDAK mengubah satu pun seeder dump tersebut. Keduanya berdiri
 * sendiri: `DatabaseSeeder` untuk memulihkan keadaan produksi, `DemoDataSeeder`
 * untuk dataset bersih yang bisa dipakai menguji §4 (empat role type) dan §5
 * (isolasi data antar perusahaan).
 *
 * Jangan menambahkan seeder Demo ke `$map` di `scripts/generate_seeders.php`
 * maupun ke `DatabaseSeeder`: generator menulis ulang kedua berkas itu dari DB
 * live dan akan menghapus entri Demo pada regenerasi berikutnya.
 * ---------------------------------------------------------------------------
 *
 * Menu dan katalog permission TIDAK memakai seeder dump. `MenusSeeder` dan
 * `PermissionsSeeder` menulis id eksplisit 1..28 dan 1..144, sedangkan migration
 * `2026-08-29-270000_AddMaterialRequestMenu` kini sudah menyisipkan menu lebih
 * dulu — keduanya langsung bentrok `pk_menus` di database yang baru dimigrasi.
 * DemoMenusSeeder dan DemoPermissionsSeeder memuat katalog yang sama persis,
 * hanya dikunci `menus.code` + `permissions.name` sehingga hidup berdampingan
 * dengan baris bikinan migration.
 *
 * Di luar cakupan (sesuai permintaan): product, BOM, dan pricelist, berikut
 * `services`, `materials`, dan `master_checkups`.
 */
final class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Urut mengikuti ketergantungan foreign key.
        $this->call(DemoMenusSeeder::class);            // kode menu = kunci otorisasi
        $this->call(DemoPermissionsSeeder::class);      // butuh menus
        $this->call(DemoMenuCategoriesSeeder::class);   // butuh menus
        $this->call(DemoSubconsSeeder::class);          // perusahaan
        $this->call(DemoUnitsSeeder::class);            // satuan + dimensi
        $this->call(DemoUnitConversionsSeeder::class);  // butuh units
        $this->call(DemoRolesSeeder::class);            // peran + role_type
        $this->call(DemoUsersSeeder::class);            // butuh roles + subcons
        $this->call(DemoRolePermissionsSeeder::class);  // butuh roles + permissions
        $this->call(DemoEmployeesSeeder::class);        // butuh users (created_by)
        $this->call(DemoMachinesSeeder::class);         // butuh users (created_by)

        $this->report();
    }

    /**
     * Ringkasan kredensial. Seeder yang selesai diam-diam memaksa orang membuka
     * DB hanya untuk tahu cara masuk.
     */
    private function report(): void
    {
        $rows = $this->db->table('users u')
            ->select('u.username, r.name AS role, r.role_type, s.name AS company, s.main')
            ->join('roles r', 'r.id = u.role_id', 'left')
            ->join('subcon_users su', 'su.user_id = u.id', 'left')
            ->join('subcons s', 's.id = su.subcon_id', 'left')
            ->whereIn('u.username', DemoUsersSeeder::usernames())
            ->orderBy('u.id')
            ->get()
            ->getResultArray();

        CLI::newLine();
        CLI::write('Dataset demo siap. Kata sandi semua pengguna: ' . DemoUsersSeeder::PASSWORD, 'green');
        CLI::newLine();
        CLI::table(
            array_map(static fn (array $r): array => [
                $r['username'],
                $r['role'] ?? '-',
                $r['role_type'] ?? '-',
                $r['company'] ?? '(tanpa perusahaan)',
                ((int) ($r['main'] ?? 0)) === 1 ? 'induk' : '',
            ], $rows),
            ['username', 'role', 'role_type', 'perusahaan', ''],
        );
    }
}
