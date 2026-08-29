<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Satuan beserta dimensinya (AUDIT_AND_REFACTOR.md §8, §10).
 *
 * `unit_dimensions` sudah diisi oleh migration `2026-08-29-120000_CreateUnitDimensions`
 * (WEIGHT / LENGTH / QUANTITY / VOLUME) — seeder ini TIDAK menyisipkannya ulang,
 * hanya mencari id-nya lewat `code`.
 *
 * Dua batasan database yang membentuk isi tabel di bawah:
 *
 *   - `units_dimension_id_foreign` — dimensi harus ada.
 *   - `uq_units_single_base_per_dimension` — index unik parsial `ON units (dimension_id)
 *     WHERE is_base`, jadi TEPAT SATU satuan dasar per dimensi. Karena itu semua
 *     penanda `is_base` dinolkan dulu sebelum baris demo ditulis; kalau tidak,
 *     satuan dasar lama akan bentrok dengan yang baru.
 */
final class DemoUnitsSeeder extends Seeder
{
    use DemoSeedTrait;

    /** name => [kode dimensi, satuan dasar dimensi itu?] */
    private const UNITS = [
        'gram'   => ['WEIGHT',   true],
        'kg'     => ['WEIGHT',   false],
        'cm'     => ['LENGTH',   true],
        'mm'     => ['LENGTH',   false],
        'm'      => ['LENGTH',   false],
        'km'     => ['LENGTH',   false],
        'pcs'    => ['QUANTITY', true],
        'lusin'  => ['QUANTITY', false],
        'Karung' => ['QUANTITY', false],
        'ml'     => ['VOLUME',   true],
        'liter'  => ['VOLUME',   false],
    ];

    public function run(): void
    {
        $now = $this->now();

        // Kosongkan penanda satuan dasar lebih dulu; lihat catatan di docblock.
        $this->db->table('units')->where('is_base', true)->update(['is_base' => false]);

        $dimensions = [];
        foreach (['WEIGHT', 'LENGTH', 'QUANTITY', 'VOLUME'] as $code) {
            $dimensions[$code] = $this->idOf('unit_dimensions', ['code' => $code]);
        }

        foreach (self::UNITS as $name => [$dimensionCode, $isBase]) {
            $this->upsert('units', ['name' => $name], [
                'dimension_id' => $dimensions[$dimensionCode],
                'is_base'      => $isBase,
                'created_at'   => $now,
                'updated_at'   => $now,
                'deleted_at'   => null,
            ]);
        }
    }
}
