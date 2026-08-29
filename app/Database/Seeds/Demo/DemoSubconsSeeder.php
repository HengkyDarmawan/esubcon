<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Perusahaan (AUDIT_AND_REFACTOR.md §4, §5).
 *
 * Jalur ini TIDAK punya tabel `companies`. Perusahaan induk ditandai
 * `subcons.main = 1` dan sisanya subcon di bawahnya — lihat docblock
 * `2026-08-29-110000_AddRoleTypeToRoles.php` dan `CompanyScopeService`:
 * `main` menjawab "perusahaan mana", `role_type` menjawab "boleh berbuat apa".
 *
 * Aturan "hanya boleh ada satu induk" TIDAK dijamin database — tidak ada unique
 * index apa pun pada `main`. Satu-satunya penjaga adalah `Subcon::create()`
 * (app/Controllers/Subcon.php:187) yang menurunkan induk lama sebelum menaikkan
 * yang baru. Seeder melewati controller, jadi ia harus menjaganya sendiri.
 */
final class DemoSubconsSeeder extends Seeder
{
    use DemoSeedTrait;

    public function run(): void
    {
        $now = $this->now();

        // Turunkan induk lama lebih dulu; lihat catatan di docblock.
        $this->db->table('subcons')->where('main', 1)->update(['main' => 0]);

        $rows = [
            [
                'code'          => 'IRC',
                'name'          => 'PT IRC INOAC INDONESIA',
                'email'         => 'purchasing@irc-inoac.co.id',
                'phone'         => '(021) 3500909',
                'address'       => 'Wisma Hayam Wuruk Lt. 7, Jl. Hayam Wuruk No. 8, Kebon Kelapa, Gambir, Jakarta Pusat, DKI Jakarta 10120',
                'npwp'          => '01.234.567.8-091.000',
                'fax'           => '(021) 5903929',
                'sk_pengukuhan' => 'PEM-00123/WPJ.06/KP.0403/2015',
                'main'          => 1,
            ],
            [
                'code'          => 'WKI',
                'name'          => 'PT WASA KHARISMA INDONESIA',
                'email'         => 'admin@wasakharisma.co.id',
                'phone'         => '(021) 5960121',
                'address'       => 'Jl. Raya Bunder KM 11, Cikupa, Kabupaten Tangerang, Banten 15710',
                'npwp'          => '02.345.678.9-402.000',
                'fax'           => '(021) 5960122',
                'sk_pengukuhan' => 'PEM-00456/WPJ.08/KP.0703/2018',
                'main'          => 0,
            ],
            [
                'code'          => 'NEXA',
                'name'          => 'PT NEXA MANDIRI SENTOSA',
                'email'         => 'admin@nexamandiri.co.id',
                'phone'         => '(021) 8834570',
                'address'       => 'Kawasan Industri Jatake Blok C-12, Jatiuwung, Kota Tangerang, Banten 15136',
                'npwp'          => '03.456.789.0-403.000',
                'fax'           => '(021) 8834571',
                'sk_pengukuhan' => 'PEM-00789/WPJ.08/KP.0703/2020',
                'main'          => 0,
            ],
        ];

        foreach ($rows as $row) {
            $code = $row['code'];
            unset($row['code']);

            $this->upsert('subcons', ['code' => $code], $row + [
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);
        }
    }
}
