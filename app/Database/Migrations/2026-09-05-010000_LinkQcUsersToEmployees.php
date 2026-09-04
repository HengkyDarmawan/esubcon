<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Buatkan baris `employees` untuk pengguna QC yang sudah memegang penugasan
 * tahap (AUDIT_AND_REFACTOR.md §4, §41).
 *
 * Sejak layar Alur QC memilih **nama karyawan** alih-alih username, daftar
 * pilihannya diambil dari `employees` yang punya akun. Pengguna QC yang lahir
 * sebelum kolom `employees.user_id` ada tidak punya baris di sana — sehingga
 * mereka akan HILANG dari daftar pilihan sementara penugasannya tetap berlaku.
 *
 * Itu jenis kekeliruan yang paling sulit dilihat: tidak ada galat, tidak ada
 * yang berubah pada perilaku lot, hanya sebuah nama yang tidak lagi muncul saat
 * seseorang membuka layarnya — dan penyuntingan berikutnya akan menghapus
 * penugasannya tanpa disengaja.
 *
 * Karena itu barisnya dibuat di sini, dengan keterangan yang benar-benar
 * diketahui: nama diambil dari username, perusahaan dari keanggotaannya. Bukan
 * karangan — keduanya memang milik pengguna itu.
 */
final class LinkQcUsersToEmployees extends Migration
{
    public function up(): void
    {
        if (! $this->columnExists('employees', 'user_id')) {
            return;
        }

        $now     = date('Y-m-d H:i:s');
        $created = 0;

        // Pengguna yang memegang penugasan tahap tetapi belum punya baris
        // karyawan. `subcon_users` dibatasi yang aktif: keanggotaan yang
        // diblokir bukan dasar untuk mendaftarkan seseorang sebagai karyawan.
        $rows = $this->db->query(
            "SELECT DISTINCT u.id AS user_id, u.username, su.subcon_id
               FROM quality_workflow_step_users a
               JOIN users u ON u.id = a.user_id
               LEFT JOIN subcon_users su ON su.user_id = u.id AND su.status = 'active'
              WHERE u.deleted_at IS NULL
                AND NOT EXISTS (SELECT 1 FROM employees e WHERE e.user_id = u.id)"
        )->getResultArray();

        foreach ($rows as $row) {
            $this->db->table('employees')->insert([
                'subcon_id'  => $row['subcon_id'] === null ? null : (int) $row['subcon_id'],
                'user_id'    => (int) $row['user_id'],
                'code'       => $this->uniqueCode((string) $row['username']),
                'name'       => $row['username'],
                'position'   => 'QC',
                // Dikatakan apa adanya: baris ini lahir dari migration, bukan
                // dari seseorang yang mendata karyawan. Yang membacanya kelak
                // perlu tahu nama itu berasal dari username, bukan dari daftar
                // kepegawaian.
                'notes'      => 'Dibuat otomatis dari akun QC yang sudah memegang penugasan tahap. '
                              . 'Lengkapi nama dan datanya lewat layar Employees.',
                'created_by' => (int) $row['user_id'],
                'updated_by' => (int) $row['user_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $created++;
        }

        if ($created > 0) {
            log_message('info', "[Employee] {$created} karyawan dibuat dari akun QC yang sudah bertugas.");
        }
    }

    /**
     * Apakah kolomnya ada — ditanyakan ke `information_schema`, BUKAN ke
     * `$this->db->fieldExists()`.
     *
     * Ini bukan kerewelan. CodeIgniter menyimpan daftar kolom tiap tabel di
     * `BaseConnection::$dataCache['field_names']`, dan cache itu tidak
     * dikosongkan ketika sebuah migration menambah kolom. Migration sebelumnya
     * memanggil `fieldExists('subcon_id', 'employees')` LALU menambah kolomnya
     * — sehingga cache berisi daftar TANPA `user_id`, dan pemeriksaan di sini
     * menjawab false untuk kolom yang sebenarnya sudah ada.
     *
     * Akibatnya migration ini berhenti diam-diam: tidak ada galat, tidak ada
     * baris yang dibuat, dan riwayatnya tetap tercatat "sudah dijalankan" —
     * jenis kegagalan yang paling sulit ditemukan. Kekeliruan yang sama patut
     * dicurigai pada migration lain yang memeriksa-lalu-mengubah dalam satu
     * proses.
     */
    private function columnExists(string $table, string $column): bool
    {
        $row = $this->db->query(
            "SELECT 1 AS ok FROM information_schema.columns
              WHERE table_schema = 'public' AND table_name = ? AND column_name = ?",
            [$table, $column],
        )->getFirstRow('array');

        return $row !== null;
    }

    /**
     * `employees.code` tidak boleh bentrok. Kode yang ditolak diam-diam akan
     * menggagalkan seluruh migration, jadi keunikannya dipastikan lebih dulu.
     */
    private function uniqueCode(string $username): string
    {
        $base = 'QC-' . strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', $username) ?? '');
        $base = substr($base === 'QC-' ? 'QC-USER' : $base, 0, 90);
        $code = $base;
        $n    = 1;

        while ($this->db->table('employees')->where('code', $code)->countAllResults() > 0) {
            $code = $base . '-' . (++$n);
        }

        return $code;
    }

    /**
     * Hanya membuang baris yang memang dibuat migration ini — dikenali dari
     * tautan akunnya, bukan dari kodenya, karena kode dapat disunting orang.
     */
    public function down(): void
    {
        if (! $this->columnExists('employees', 'user_id')) {
            return;
        }

        $this->db->query(
            "DELETE FROM employees
              WHERE user_id IS NOT NULL
                AND notes LIKE 'Dibuat otomatis dari akun QC%'
                AND id NOT IN (SELECT employee_id FROM checkup_stages WHERE employee_id IS NOT NULL)"
        );
    }
}
