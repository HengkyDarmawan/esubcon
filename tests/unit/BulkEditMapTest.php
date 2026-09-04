<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\AccessMap;
use Config\BulkEditMap;

/**
 * Peta ubah-massal harus konsisten dengan model dan katalog izin.
 *
 * Ketiga kesalahan yang diuji di sini sama-sama TIDAK BERSUARA saat berjalan:
 *
 *   - Kolom yang tidak ada di `$allowedFields` dibuang `Model::update()` diam-diam,
 *     sehingga hasilnya terbaca sebagai "berhasil, tetapi tidak berubah".
 *   - Izin yang tidak ada di katalog `AccessMap` tidak pernah dimiliki siapa pun,
 *     sehingga tombolnya hilang tanpa penjelasan.
 *   - Sumber pilihan yang salah nama menghasilkan dropdown kosong.
 *
 * Semuanya baru ketahuan di produksi kalau tidak dijaga di sini.
 *
 * @internal
 */
final class BulkEditMapTest extends CIUnitTestCase
{
    private BulkEditMap $map;
    private AccessMap $access;

    protected function setUp(): void
    {
        parent::setUp();

        $this->map    = new BulkEditMap();
        $this->access = new AccessMap();
    }

    public function testSetiapFieldAdaDiAllowedFieldsModelnya(): void
    {
        $this->assertSame(
            [],
            $this->map->unknownFields(),
            'Ada field yang tidak akan pernah tersimpan karena di luar $allowedFields model.',
        );
    }

    public function testSetiapIzinAdaDiKatalogAccessMap(): void
    {
        $catalog = array_flip($this->access->catalogKeys());

        foreach (array_merge($this->map->modules, $this->map->pivots) as $key => $entry) {
            $permission = $this->map->permissionFor($entry);

            $this->assertArrayHasKey(
                $permission,
                $catalog,
                sprintf('Izin "%s" untuk "%s" tidak ada di katalog AccessMap.', $permission, $key),
            );
        }
    }

    public function testSetiapSumberPilihanTerdaftar(): void
    {
        foreach ($this->map->modules as $key => $module) {
            foreach ($module['fields'] as $name => $field) {
                if (($field['type'] ?? '') !== 'select') {
                    continue;
                }

                $this->assertArrayHasKey(
                    $field['source'],
                    $this->map->sources,
                    sprintf('Sumber "%s" pada %s.%s tidak terdaftar.', $field['source'], $key, $name),
                );
            }
        }

        foreach ($this->map->pivots as $key => $pivot) {
            foreach (['left', 'right'] as $side) {
                $this->assertArrayHasKey(
                    $pivot[$side]['source'],
                    $this->map->sources,
                    sprintf('Sumber "%s" pada pivot %s tidak terdaftar.', $pivot[$side]['source'], $key),
                );
            }
        }
    }

    public function testFieldLintasPerusahaanDisembunyikanDariPenggunaBiasa(): void
    {
        foreach (array_keys($this->map->modules) as $key) {
            $sempit = $this->map->fieldsFor($key, false);
            $luas   = $this->map->fieldsFor($key, true);

            foreach ($sempit as $name => $field) {
                $this->assertNotSame(
                    BulkEditMap::REQUIRES_CROSS_COMPANY,
                    $field['requires'] ?? null,
                    sprintf('%s.%s bocor ke pengguna non-lintas-perusahaan.', $key, $name),
                );
            }

            $this->assertGreaterThanOrEqual(count($sempit), count($luas));
        }
    }

    public function testSisiKananPivotSelaluPerusahaan(): void
    {
        // Layar matriks dan `BulkUpdateService::link()` sama-sama memperlakukan
        // sisi kanan sebagai perusahaan: `assertSubcon()` dipanggil atasnya, dan
        // `applySubconFilter()` memakai kolomnya. Pivot yang sisi kanannya bukan
        // perusahaan akan lolos tanpa pemeriksaan hak sama sekali.
        foreach ($this->map->pivots as $key => $pivot) {
            $this->assertSame(
                'subcons',
                $pivot['right']['source'],
                sprintf('Sisi kanan pivot "%s" harus perusahaan.', $key),
            );
            $this->assertSame('subcon_id', $pivot['right']['column']);
        }
    }

    public function testPenjagaMenunjukFieldYangMemangAda(): void
    {
        foreach ($this->map->modules as $key => $module) {
            foreach ($module['guarded']['fields'] ?? [] as $field) {
                $this->assertArrayHasKey(
                    $field,
                    $module['fields'],
                    sprintf('Penjaga modul "%s" menyebut field "%s" yang tidak ada.', $key, $field),
                );
            }
        }

        foreach (array_merge($this->map->modules, $this->map->pivots) as $key => $entry) {
            foreach ($entry['guarded']['dependents'] ?? [] as $dependent) {
                foreach (['table', 'column', 'label'] as $bagian) {
                    $this->assertArrayHasKey(
                        $bagian,
                        $dependent,
                        sprintf('Penggantung pada "%s" tidak menyebut "%s".', $key, $bagian),
                    );
                }
            }
        }
    }

    public function testModulBerkolomPerusahaanMenandaiScopeColumn(): void
    {
        foreach ($this->map->modules as $key => $module) {
            if (! isset($module['fields']['subcon_id'])) {
                continue;
            }

            $this->assertSame(
                'subcon_id',
                $module['scopeColumn'],
                sprintf('Modul "%s" mengubah subcon_id tetapi barisnya tidak disaring per perusahaan.', $key),
            );
        }
    }

    /**
     * Nama route pada `listRoute` harus benar-benar terdaftar.
     *
     * `route_to()` atas nama yang tidak dikenal tidak melempar apa pun — ia
     * mengembalikan `false`, dan hasilnya adalah tombol ber-`href=""` yang tidak
     * menuju ke mana pun. Gagal yang paling mudah lolos justru yang seperti ini:
     * halamannya tetap terbuka, tombolnya tetap tergambar.
     *
     * `Boot::bootTest()` tidak memuat `Routes.php`, jadi route dimuat di sini.
     */
    public function testListRouteTiapPivotTerdaftar(): void
    {
        service('routes')->loadRoutes();

        foreach ($this->map->pivots as $key => $pivot) {
            $this->assertNotFalse(
                route_to($pivot['listRoute']),
                sprintf(
                    'listRoute "%s" pada pivot "%s" bukan nama route yang terdaftar.',
                    $pivot['listRoute'],
                    $key,
                ),
            );
        }
    }

    /**
     * Kunci id pada kotak centang harus kunci yang memang dipakai view itu.
     *
     * Kolom aksi massal dipasang ke empat belas layar sekaligus dengan menebak
     * bahwa tiap baris punya kunci `id`. Tebakan itu meleset di
     * `subcon_users.php`, yang query-nya menamai kolom itu `subcon_user_id`,
     * dan halamannya mati sebelum satu baris pun tergambar.
     *
     * Yang diperiksa di sini adalah tanda yang membedakan keduanya: kunci yang
     * BENAR selalu sudah dipakai tombol Edit/Hapus pada baris yang sama, jadi ia
     * muncul lebih dari sekali di berkasnya. Kunci yang salah hanya muncul pada
     * baris kotak centang itu sendiri.
     */
    public function testKunciIdKotakCentangDipakaiJugaDiTempatLain(): void
    {
        $views = glob(APPPATH . 'Views/dashboards/*.php');
        $diuji = 0;

        foreach ($views as $path) {
            $isi = file_get_contents($path);

            if (! preg_match('/class="bulk-check" value="<\?= \(int\) \$(\w+)\[\'(\w+)\'\]/', $isi, $cocok)) {
                continue;
            }

            $diuji++;
            [, $variabel, $kunci] = $cocok;
            $ekspresi = '$' . $variabel . "['" . $kunci . "']";

            $this->assertGreaterThan(
                1,
                substr_count($isi, $ekspresi),
                sprintf(
                    '%s memakai %s pada kotak centang, tetapi kunci itu tidak dipakai di tempat lain '
                    . 'pada berkas yang sama — tanda bahwa baris hasil query tidak memilikinya.',
                    basename($path),
                    $ekspresi,
                ),
            );
        }

        $this->assertGreaterThan(0, $diuji, 'Tidak ada satu pun layar yang terpasang kotak centang.');
    }
}
