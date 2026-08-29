<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Master mesin (AUDIT_AND_REFACTOR.md §41).
 *
 * Dipakai `checkups.machine_id` sebagai mesin pelaksana sebuah lot produksi.
 * `capacity` adalah kapasitas per shift dalam satuan pcs.
 *
 * Seperti `employees`, tabel ini juga belum punya `subcon_id` — masternya global.
 */
final class DemoMachinesSeeder extends Seeder
{
    use DemoSeedTrait;

    /** [code, name, capacity per shift (pcs), notes] */
    private const MACHINES = [
        ['MCH-001', 'Mesin Jahit Juki DDL-8700',   600, 'Jahit lurus, lini 1'],
        ['MCH-002', 'Mesin Obras Siruba 747',      450, 'Obras 4 benang, lini 1'],
        ['MCH-003', 'Mesin Potong Eastman 629',    900, 'Pemotongan bahan gulungan'],
        ['MCH-004', 'Mesin Press Hashima HP-450',  300, 'Press interlining, area finishing'],
    ];

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        foreach (self::MACHINES as [$code, $name, $capacity, $notes]) {
            $this->upsert('machines', ['code' => $code], [
                'name'       => $name,
                'capacity'   => $capacity,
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
