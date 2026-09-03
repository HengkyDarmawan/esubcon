<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Katalog alasan barang dinyatakan NG (AUDIT_AND_REFACTOR.md §45, §48).
 *
 * Dua tabel, dua generasi, keduanya masih hidup:
 *
 * - `master_checkups` adalah katalog lama. `ng_checkups.master_checkup_id`
 *   menunjuk ke sini dan layar `dashboards/master_checkup.php` masih membacanya.
 * - `ng_reasons` adalah penggantinya (migration `2026-08-29-190000`): punya
 *   `code`, `is_active`, dan `subcon_id` sehingga tiap perusahaan boleh punya
 *   daftar alasannya sendiri.
 *
 * Keduanya diisi dengan daftar yang sama supaya baris `ng_checkups` bikinan
 * `DemoCheckupsSeeder` dapat menunjuk ke keduanya sekaligus — persis seperti
 * dual-write yang diminta §96 selama pembacaan belum berpindah.
 *
 * `ng_reasons` dibuat per subcon, bukan global, karena kolomnya memang menyediakan
 * itu dan justru pemisahan itulah yang perlu bisa diuji.
 */
final class DemoMasterCheckupsSeeder extends Seeder
{
    use DemoSeedTrait;

    /** [kode, nama alasan] */
    private const REASONS = [
        ['NG-JHT', 'Jahitan lepas atau loncat'],
        ['NG-NDA', 'Noda pada bahan'],
        ['NG-UKR', 'Ukuran tidak sesuai spesifikasi'],
        ['NG-WRN', 'Warna belang atau tidak rata'],
        ['NG-AKS', 'Aksesori (kancing/resleting) rusak'],
        ['NG-SBK', 'Bahan sobek atau berlubang'],
    ];

    public function run(): void
    {
        $now = $this->now();

        foreach (self::REASONS as [, $name]) {
            $this->upsert('master_checkups', ['name' => $name], [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ([DemoScenario::IRC, DemoScenario::WKI, DemoScenario::NEXA] as $subconCode) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);

            foreach (self::REASONS as [$code, $name]) {
                $this->upsert('ng_reasons', ['subcon_id' => $subconId, 'code' => $code], [
                    'name'       => $name,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
