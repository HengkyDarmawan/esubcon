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
 * 3. `subcon_users.status` harus 'active' (CHECK IN ('active','banned')), dan
 *    `users.telp` NOT NULL.
 *
 * Kata sandi seragam supaya dataset ini gampang dipakai; di-hash saat seeder
 * jalan dengan algoritma yang sama seperti `User::create()`
 * (app/Controllers/User.php:41) dan diverifikasi `password_verify()` di login.
 */
final class DemoUsersSeeder extends Seeder
{
    use DemoSeedTrait;

    public const PASSWORD = 'password123';

    /** [username, role, kode subcon atau null bila tanpa perusahaan] */
    private const USERS = [
        ['superadmin',    'admin',          null],
        ['principal.irc', 'principal',      'IRC'],
        ['subcon.wki',    'penjahit',       'WKI'],
        ['qc1.wki',       'admin_checkup2', 'WKI'],
        ['qc2.wki',       'admin_checkup3', 'WKI'],
        ['subcon.nexa',   'penjahit',       'NEXA'],
        ['qc1.nexa',      'admin_checkup2', 'NEXA'],
        ['qc2.nexa',      'admin_checkup3', 'NEXA'],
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

        foreach (self::USERS as $i => [$username, $roleName, $subconCode]) {
            $userId = $this->upsert('users', ['username' => $username], [
                'role_id'     => $this->idOf('roles', ['name' => $roleName]),
                'email'       => $username . '@demo.test',
                'password'    => $password,
                'telp'        => '0800000000' . ($i + 1),
                'reset_token' => null,
                'created_at'  => $now,
                'updated_at'  => $now,
                'deleted_at'  => null,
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
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
