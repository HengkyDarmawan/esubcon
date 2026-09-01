<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Master karyawan (AUDIT_AND_REFACTOR.md §41).
 *
 * Dipakai `checkups` sebagai pelaksana tiap tahap QC — kolom `employee_id`,
 * `employee_id2`, `employee_id3` di `CheckupModel`.
 *
 * Catatan: tabel `employees` TIDAK punya `subcon_id` maupun `deleted_at`. Jadi
 * daftar karyawan bersifat global, belum terpisah per perusahaan — §5 baru
 * ditegakkan pada dokumen, bukan pada master ini.
 */
final class DemoEmployeesSeeder extends Seeder
{
    use DemoSeedTrait;

    /** [code, name, position, notes] */
    private const EMPLOYEES = [
        ['EMP-001', 'Siti Rahmawati',   'Operator Jahit',   'Shift pagi, lini jahit 1'],
        ['EMP-002', 'Budi Santoso',     'Operator Potong',  'Shift pagi, meja potong A'],
        ['EMP-003', 'Dewi Lestari',     'QC Inspector',     'Pemeriksaan tahap 2 dan 3'],
        ['EMP-004', 'Agus Prasetyo',    'Leader Produksi',  'Penanggung jawab lot produksi'],
        ['EMP-005', 'Rina Kusumawati',  'Admin Produksi',   'Pencatatan hasil produksi harian'],
    ];

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        foreach (self::EMPLOYEES as [$code, $name, $position, $notes]) {
            $this->upsert('employees', ['code' => $code], [
                'name'       => $name,
                'position'   => $position,
                'notes'      => $notes,
                'created_by' => $createdBy,
                'updated_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
