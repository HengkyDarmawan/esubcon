<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Karyawan menjadi milik sebuah perusahaan, dan boleh punya akun login
 * (AUDIT_AND_REFACTOR.md §4, §5, §41).
 *
 * ---------------------------------------------------------------------------
 * DUA MASALAH YANG DITUTUP SEKALIGUS
 *
 * **1. `employees` tidak punya pemilik.** Ia satu-satunya master operasional
 * yang tidak bercolumn `subcon_id`, sehingga daftar karyawan bersifat global:
 * setiap perusahaan melihat karyawan perusahaan lain, dan dapat memilihnya
 * sebagai pemeriksa lot miliknya. §5 selama ini ditegakkan pada dokumen, tetapi
 * tidak pada master ini.
 *
 * **2. Orang yang memeriksa dan orang yang login adalah dua daftar terpisah.**
 * `checkups.employee_id` mencatat siapa yang memeriksa; `users` menentukan siapa
 * yang boleh menekan tombolnya. Tidak ada yang menghubungkan keduanya, sehingga
 * "Dewi Lestari, QC Inspector" pada satu daftar tidak dapat dipastikan orang
 * yang sama dengan `qc1.wki` pada daftar lainnya.
 *
 * `user_id` menyambungkannya, dan dengan begitu layar Alur QC dapat menugaskan
 * tahap kepada NAMA ORANG alih-alih kepada sebuah username.
 * ---------------------------------------------------------------------------
 * `subcon_id` SENGAJA NULLABLE, DAN TIDAK DI-BACKFILL
 *
 * Karyawan yang sudah ada dipakai lot milik LEBIH DARI SATU perusahaan — pada
 * database ini, kelimanya menyentuh dua subcon sekaligus. Tidak ada jawaban
 * tunggal untuk "ini karyawan siapa", dan §144 melarang menebaknya: mengklaim
 * seseorang bekerja di perusahaan yang belum tentu benar adalah kekeliruan yang
 * tidak menampakkan diri sampai ada yang memeriksa lot atas namanya.
 *
 * Jadi barisnya dibiarkan kosong dan DILAPORKAN — `php spark access:audit`
 * menyebutkan setiap karyawan tanpa perusahaan sampai seseorang menentukannya.
 * Karyawan BARU wajib punya perusahaan; itu dijaga layarnya, bukan kolomnya.
 * ---------------------------------------------------------------------------
 */
final class AddCompanyAndLoginToEmployees extends Migration
{
    public function up(): void
    {
        if (! $this->columnExists('employees', 'subcon_id')) {
            $this->forge->addColumn('employees', [
                'subcon_id' => ['type' => 'INT', 'null' => true, 'after' => 'id'],
            ]);

            // RESTRICT, bukan CASCADE: menghapus perusahaan tidak boleh
            // menghapus riwayat siapa saja yang pernah bekerja padanya (§64).
            $this->db->query(
                'ALTER TABLE employees ADD CONSTRAINT emp_subcon_id_foreign
                 FOREIGN KEY (subcon_id) REFERENCES subcons(id)
                 ON DELETE RESTRICT ON UPDATE CASCADE'
            );
            $this->db->query('CREATE INDEX idx_employees_subcon ON employees (subcon_id)');
        }

        if (! $this->columnExists('employees', 'user_id')) {
            $this->forge->addColumn('employees', [
                'user_id' => ['type' => 'INT', 'null' => true, 'after' => 'subcon_id'],
            ]);

            $this->db->query(
                'ALTER TABLE employees ADD CONSTRAINT emp_user_id_foreign
                 FOREIGN KEY (user_id) REFERENCES users(id)
                 ON DELETE RESTRICT ON UPDATE CASCADE'
            );

            // Satu akun milik satu karyawan. Tanpa ini, dua karyawan dapat
            // menunjuk akun yang sama dan "siapa memeriksa" kembali menjadi
            // pertanyaan tanpa jawaban tunggal — persis keadaan yang hendak
            // diperbaiki kolom ini.
            $this->db->query(
                'CREATE UNIQUE INDEX uq_employees_user ON employees (user_id) WHERE user_id IS NOT NULL'
            );
        }

        // Karyawan berhenti bekerja; lotnya tidak. Menghapus keras barisnya akan
        // memutus `checkups.employee_id` dan menghilangkan keterangan siapa yang
        // memeriksa (§64) — jadi penghapusan di sini penandaan, seperti master
        // lain sejak `2026-06-17-000000`.
        if (! $this->columnExists('employees', 'deleted_at')) {
            $this->forge->addColumn('employees', [
                'deleted_at' => ['type' => 'TIMESTAMP', 'null' => true, 'default' => null],
            ]);
        }

        $orphans = (int) $this->db->query(
            'SELECT COUNT(*) AS n FROM employees WHERE subcon_id IS NULL'
        )->getFirstRow('array')['n'];

        if ($orphans > 0) {
            log_message('warning', sprintf(
                '[Employee] %d karyawan belum punya perusahaan. Perusahaannya TIDAK ditebak '
                . '(§144); jalankan `php spark access:audit` untuk daftarnya.',
                $orphans,
            ));
        }
    }

    public function down(): void
    {
        foreach (['uq_employees_user', 'idx_employees_subcon'] as $index) {
            $this->db->query("DROP INDEX IF EXISTS {$index}");
        }

        foreach (['emp_user_id_foreign', 'emp_subcon_id_foreign'] as $constraint) {
            $this->db->query("ALTER TABLE employees DROP CONSTRAINT IF EXISTS {$constraint}");
        }

        foreach (['user_id', 'subcon_id', 'deleted_at'] as $column) {
            if ($this->columnExists('employees', $column)) {
                $this->forge->dropColumn('employees', $column);
            }
        }
    }
    /**
     * Apakah kolomnya ada — ditanyakan ke `information_schema`, BUKAN ke
     * `$this->db->fieldExists()`.
     *
     * CodeIgniter menyimpan daftar kolom tiap tabel di
     * `BaseConnection::$dataCache['field_names']`, dan cache itu TIDAK
     * dikosongkan ketika sebuah migration menambah kolom. Memeriksa-lalu-
     * mengubah dalam satu proses karena itu meninggalkan cache basi: pemeriksaan
     * berikutnya menjawab tentang keadaan sebelum perubahan.
     *
     * Yang membuatnya berbahaya bukan salahnya, melainkan diamnya — migration
     * melewati pekerjaannya, tidak melempar apa pun, dan tetap tercatat "sudah
     * dijalankan". Kekeliruan yang sama patut dicurigai pada migration lain
     * yang berpola sama.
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
}
