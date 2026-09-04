<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Pengguna beserta keanggotaan perusahaannya (AUDIT_AND_REFACTOR.md §4, §5).
 *
 * Satu pengguna untuk setiap kombinasi peran x perusahaan, supaya isolasi data
 * §5 benar-benar bisa diuji: user WKI harus gagal membuka dokumen NEXA.
 *
 * Tiga aturan keras yang dijaga seeder ini:
 *
 * 1. `superadmin` TIDAK punya baris `subcon_users`. §4: "Super Admin is NOT the
 *    PT IRC operational user... a mandatory separation from the current design."
 *    Data lama justru menaruh admin di subcon 1. Login untuk kasus ini ditangani
 *    pengecualian di `Auth::login()`.
 *
 * 2. Pengguna lain tepat SATU baris `subcon_users`. Lebih dari satu membuat
 *    `CompanyScopeService::resolve()` (baris 260-271) memaksa `subcon_id = null`
 *    dan memperlakukan pengguna sebagai tidak berhak — gagal tertutup.
 *
 * 3. `subcon_users.status` harus 'active' atau 'banned' (CHECK), dan
 *    `users.telp` NOT NULL.
 *
 * Kata sandi seragam supaya dataset ini gampang dipakai; di-hash saat seeder
 * jalan dengan algoritma yang sama seperti `User::create()`
 * (app/Controllers/User.php:41) dan diverifikasi `password_verify()` di login.
 *
 * ---------------------------------------------------------------------------
 * DUA PENGGUNA YANG SENGAJA "RUSAK"
 *
 * `subcon.banned` dan `user.dihapus` ada untuk menguji jalur penolakan, dan
 * keduanya menyoroti hal yang sama: `CompanyScopeService::resolve()`
 * (baris 460-466) menggabung `subcon_users` dan `users` TANPA menyaring
 * `su.status` maupun `u.deleted_at`. Artinya keanggotaan yang dibekukan dan
 * pengguna yang sudah dihapus masih menghasilkan `subcon_id` yang sah di lapisan
 * scope; penolakannya — bila ada — bergantung sepenuhnya pada `Auth::login()`.
 *
 * Keduanya disediakan justru supaya perilaku itu dapat diperiksa dengan mata,
 * bukan dikira-kira.
 * ---------------------------------------------------------------------------
 */
final class DemoUsersSeeder extends Seeder
{
    use DemoSeedTrait;

    public const PASSWORD = 'password123';

    private const ACTIVE = 'active';
    private const BANNED = 'banned';

    /** [username, peran, kode subcon atau null, status keanggotaan, dihapus?] */
    private const USERS = [
        ['superadmin',     'admin',          null,                self::ACTIVE, false],

        // Sisi pemberi kerja. Dua pengguna pada perusahaan yang sama menguji
        // bahwa lingkup data mengikuti PERUSAHAAN, bukan orangnya.
        ['principal.irc',  'principal',      DemoScenario::IRC,   self::ACTIVE, false],
        ['principal.irc2', 'principal',      DemoScenario::IRC,   self::ACTIVE, false],
        ['qc.irc',         'qc',             DemoScenario::IRC,   self::ACTIVE, false],

        // Sisi penerima kerja. Kedua QC tiap subcon memakai peran yang SAMA;
        // yang membedakan tahapnya adalah penugasan di `DemoQcAssignmentsSeeder`
        // — qc1 memegang tahap 2, qc2 memegang tahap akhir.
        ['subcon.wki',     'penjahit',       DemoScenario::WKI,   self::ACTIVE, false],
        ['qc1.wki',        'qc',             DemoScenario::WKI,   self::ACTIVE, false],
        ['qc2.wki',        'qc',             DemoScenario::WKI,   self::ACTIVE, false],
        ['subcon.nexa',    'penjahit',       DemoScenario::NEXA,  self::ACTIVE, false],
        ['qc1.nexa',       'qc',             DemoScenario::NEXA,  self::ACTIVE, false],
        ['qc2.nexa',       'qc',             DemoScenario::NEXA,  self::ACTIVE, false],

        // Dua kasus penolakan — lihat docblock kelas.
        ['subcon.banned',  'penjahit',       DemoScenario::NEXA,  self::BANNED, false],
        ['user.dihapus',   'penjahit',       DemoScenario::WKI,   self::ACTIVE, true],
    ];

    /**
     * Diturunkan dari self::USERS supaya tidak ada daftar kedua yang bisa
     * ketinggalan saat susunan pengguna berubah.
     *
     * @return list<string>
     */
    public static function usernames(): array
    {
        return array_column(self::USERS, 0);
    }

    public function run(): void
    {
        $now      = $this->now();
        $password = password_hash(self::PASSWORD, PASSWORD_DEFAULT);

        foreach (self::USERS as $i => [$username, $roleName, $subconCode, $status, $deleted]) {
            $userId = $this->upsert('users', ['username' => $username], [
                'role_id'     => $this->idOf('roles', ['name' => $roleName]),
                'email'       => $username . '@demo.test',
                'password'    => $password,
                'telp'        => '0800000000' . ($i + 1),
                'reset_token' => null,
                'created_at'  => $now,
                'updated_at'  => $now,
                // Soft delete ditetapkan di sini, bukan di seeder soft-delete
                // tersendiri: pengguna yang dihapus adalah bagian dari susunan
                // akun, dan memisahkannya membuat daftar di atas berbohong.
                'deleted_at' => $deleted ? $now : null,
            ]);

            // Buang keanggotaan lama supaya aturan (2) tetap terjaga saat
            // seeder dijalankan ulang atau perusahaan pengguna berubah.
            $this->db->table('subcon_users')->where('user_id', $userId)->delete();

            if ($subconCode === null) {
                continue; // aturan (1)
            }

            $this->db->table('subcon_users')->insert([
                'user_id'    => $userId,
                'subcon_id'  => $this->idOf('subcons', ['code' => $subconCode]),
                'status'     => $status,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
