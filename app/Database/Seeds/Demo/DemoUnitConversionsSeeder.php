<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Konversi satuan global (AUDIT_AND_REFACTOR.md §7, §8, §13).
 *
 * Semantik satu baris: `ratio` satuan `unit_id` SETARA `ratio2` satuan `unit_id2`
 * — bukan sebaliknya. Lihat `UnitConversionService::convertByUnitNames()`
 * (app/Services/UnitConversionService.php:105-122) dan `ratioBetween()` (baris 461).
 *
 * Semua pasangan di bawah SEDIMENSI, sehingga memenuhi maksud §8: `kg -> pcs`
 * tidak bisa dirangkai dari tabel ini.
 *
 * Yang sengaja TIDAK diikutkan: `Karung -> kg` (1 : 25) dari data lama. Aturan itu
 * sah secara bisnis tetapi lintas dimensi (QUANTITY -> WEIGHT) dan hanya berlaku
 * untuk material tertentu. §9 menempatkannya di `product_unit_conversions` yang
 * terikat item — dan tabel itu butuh `product_id`/`material_id`, di luar cakupan
 * dataset demo ini.
 */
final class DemoUnitConversionsSeeder extends Seeder
{
    use DemoSeedTrait;

    /** [satuan A, satuan B, ratio A, ratio B] — "ratio A satuan A setara ratio B satuan B" */
    private const CONVERSIONS = [
        ['kg',    'gram', '1', '1000'],
        ['cm',    'mm',   '1', '10'],
        ['m',     'cm',   '1', '100'],
        ['km',    'm',    '1', '1000'],
        ['lusin', 'pcs',  '1', '12'],
        ['liter', 'ml',   '1', '1000'],
    ];

    public function run(): void
    {
        foreach (self::CONVERSIONS as [$from, $to, $ratio, $ratio2]) {
            $this->upsert(
                'unit_conversions',
                [
                    'unit_id'  => $this->idOf('units', ['name' => $from]),
                    'unit_id2' => $this->idOf('units', ['name' => $to]),
                ],
                [
                    'ratio'  => $ratio,
                    'ratio2' => $ratio2,
                ],
            );
        }
    }
}
