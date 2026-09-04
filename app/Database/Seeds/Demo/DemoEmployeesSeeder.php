<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Karyawan tiap perusahaan, beserta akun QC-nya (§4, §5, §41).
 *
 * Dipakai `checkups` sebagai pelaksana tiap tahap QC, dan — sejak
 * `employees.user_id` ada — sebagai satu-satunya daftar orang yang dapat
 * ditugaskan pada tahap di layar Alur QC.
 *
 * ---------------------------------------------------------------------------
 * TIGA HAL YANG DIPERLIHATKAN SUSUNAN INI
 *
 * 1. **Karyawan milik perusahaan.** Dulu tabel ini tanpa `subcon_id`, sehingga
 *    daftarnya global dan tiap perusahaan melihat karyawan perusahaan lain.
 *    Di sini tiap perusahaan punya orangnya sendiri, dan penyaring §5 pada
 *    layar Employees benar-benar dapat diuji.
 *
 * 2. **Sebagian karyawan punya akun, sebagian tidak.** Operator jahit tidak
 *    perlu login; QC perlu. Keduanya ada supaya perbedaannya terlihat — dan
 *    supaya daftar pilihan petugas di Alur QC terbukti hanya memuat yang
 *    berakun.
 *
 * 3. **Akun QC-nya sudah ada sebelum seeder ini.** `DemoUsersSeeder` yang
 *    membuatnya; di sini keduanya ditautkan. Urutan itu disengaja: akun demo
 *    punya kata sandi yang tercantum di `docs/DEMO_ACCOUNTS.md`, dan
 *    menerbitkannya ulang dari sini akan membuat dokumen itu berbohong.
 * ---------------------------------------------------------------------------
 */
final class DemoEmployeesSeeder extends Seeder
{
    use DemoSeedTrait;

    /** kode subcon => [kode, nama, posisi, catatan, username akun atau null] */
    private const EMPLOYEES = [
        DemoScenario::IRC => [
            ['EMP-IRC-01', 'Dewi Lestari',    'QC Inspector',    'Pemeriksaan barang jadi masuk', 'qc.irc'],
            ['EMP-IRC-02', 'Rina Kusumawati', 'Admin Produksi',  'Pencatatan penerimaan FG',      null],
        ],
        DemoScenario::WKI => [
            ['EMP-WKI-01', 'Siti Rahmawati',  'Operator Jahit',  'Shift pagi, lini jahit 1',      null],
            ['EMP-WKI-02', 'Budi Santoso',    'QC Tahap 2',      'Pemeriksaan tahap kedua',       'qc1.wki'],
            ['EMP-WKI-03', 'Agus Prasetyo',   'QC Akhir',        'Pemeriksaan tahap akhir',       'qc2.wki'],
        ],
        DemoScenario::NEXA => [
            ['EMP-NEX-01', 'Sri Wahyuni',     'Operator Potong', 'Shift pagi, meja potong A',     null],
            ['EMP-NEX-02', 'Joko Purnomo',    'QC Tahap 2',      'Pemeriksaan tahap kedua',       'qc1.nexa'],
            ['EMP-NEX-03', 'Lilis Suryani',   'QC Akhir',        'Pemeriksaan tahap akhir',       'qc2.nexa'],
        ],
    ];

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        // Dibersihkan LEBIH DULU, bukan sesudah.
        //
        // Migration `LinkQcUsersToEmployees` membuatkan karyawan untuk tiap akun
        // QC yang sudah memegang penugasan — jaring pengaman bagi database yang
        // sudah berjalan. Pada dataset demo, susunan di bawah yang berlaku, dan
        // baris migration itu memegang `user_id` yang sama. `uq_employees_user`
        // akan menolak yang kedua, jadi urutannya menentukan: membersihkan
        // sesudah upsert berarti seeder gagal sebelum sempat membersihkan.
        $this->clearSupersededRows();

        foreach (self::EMPLOYEES as $subconCode => $people) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);

            foreach ($people as [$code, $name, $position, $notes, $username]) {
                $this->upsert('employees', ['code' => $code], [
                    'subcon_id'  => $subconId,
                    'user_id'    => $username === null ? null : $this->idOf('users', ['username' => $username]),
                    'name'       => $name,
                    'position'   => $position,
                    'notes'      => $notes,
                    'created_by' => $createdBy,
                    'updated_by' => $createdBy,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]);
            }
        }

    }

    /**
     * Buang karyawan demo yang tidak lagi disebut daftar di atas.
     *
     * Dua asalnya, dan keduanya sisa bentuk lama:
     *
     *   - `EMP-001`..`EMP-005`, susunan sebelum karyawan punya perusahaan.
     *     Kelimanya kini tanpa `subcon_id` dan tidak dapat dipakai apa pun;
     *     membiarkannya berarti dataset demo memperlihatkan keadaan yang justru
     *     hendak diperbaiki.
     *   - baris bikinan migration `LinkQcUsersToEmployees`, yang memegang
     *     `user_id` yang sama dengan susunan di atas dan akan menabrak
     *     `uq_employees_user`.
     *
     * Yang sudah dipakai memeriksa TIDAK dihapus — itu berarti membuang
     * keterangan siapa yang memeriksa (§64), dan kedua foreign key-nya memang
     * RESTRICT. Yang tersisa seperti itu akan muncul di `php spark access:audit`
     * dan ditentukan orang, bukan dibereskan diam-diam.
     */
    private function clearSupersededRows(): void
    {
        $keep = [];

        foreach (self::EMPLOYEES as $people) {
            foreach ($people as [$code]) {
                $keep[] = $code;
            }
        }

        $this->db->table('employees')
            ->whereNotIn('code', $keep)
            ->groupStart()
                ->like('code', 'EMP-', 'after')
                ->orLike('code', 'QC-', 'after')
            ->groupEnd()
            ->where('id NOT IN (SELECT employee_id FROM checkup_stages WHERE employee_id IS NOT NULL)', null, false)
            ->where('id NOT IN (SELECT employee_id FROM checkups WHERE employee_id IS NOT NULL)', null, false)
            ->where('id NOT IN (SELECT employee_id2 FROM checkups WHERE employee_id2 IS NOT NULL)', null, false)
            ->where('id NOT IN (SELECT employee_id3 FROM checkups WHERE employee_id3 IS NOT NULL)', null, false)
            ->delete();
    }
}
