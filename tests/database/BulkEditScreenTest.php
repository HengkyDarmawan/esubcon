<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Support\AccessMapInstaller;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Ketiga layar ubah-massal harus benar-benar terbuka.
 *
 * Peta dan mesinnya sudah dijaga `BulkEditMapTest`, tetapi kedua kegagalan yang
 * sampai ke pengguna justru lolos dari sana, karena keduanya baru muncul saat
 * halamannya DIRENDER:
 *
 *   - `subcon_users.php` memakai kunci `id`, sedangkan query menamainya
 *     `subcon_user_id`. Halamannya mati sebelum satu baris pun tergambar.
 *   - `BulkEdit::linkForm()` bertipe kembalian `ResponseInterface`, sedangkan
 *     `view()` menghasilkan `string`. TypeError pada setiap pemuatan.
 *
 * Tidak satu pun dapat ditangkap tanpa memuat halamannya. Karena itu di sini
 * halamannya benar-benar diminta lewat route-nya, sebagai pengguna sungguhan.
 *
 * Fixture-nya dibuat sendiri: `ENVIRONMENT=testing` mengalihkan seluruh koneksi
 * ke grup `tests` (app/Config/Database.php:213), dan basis data itu kosong.
 * Seluruh baris yang dibuat di sini bertanda `BULKTEST-` dan dihapus lagi
 * setelahnya — disiplin yang sama dengan `OwnerRequiredTest`.
 *
 * @internal
 */
final class BulkEditScreenTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $refresh   = false;
    protected $namespace = 'App';

    private const TANDA = 'BULKTEST-';

    private int $roleId;
    private int $userId;
    private int $subconId;
    private string $subconCode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bersihkan();

        $now = date('Y-m-d H:i:s');

        $this->db->table('roles')->insert([
            'name'       => self::TANDA . 'admin',
            'role_type'  => 'SUPER_ADMIN',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->roleId = (int) $this->db->insertID('roles_id_seq');

        $this->db->table('users')->insert([
            'role_id'    => $this->roleId,
            'username'   => self::TANDA . 'super',
            'email'      => 'bulktest@example.test',
            'password'   => password_hash('rahasia', PASSWORD_DEFAULT),
            'telp'       => '0',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->userId = (int) $this->db->insertID('users_id_seq');

        $this->subconCode = self::TANDA . 'CO';
        $this->db->table('subcons')->insert([
            'code'       => $this->subconCode,
            'name'       => self::TANDA . 'Company',
            'main'       => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->subconId = (int) $this->db->insertID('subcons_id_seq');

        $this->db->table('subcon_users')->insert([
            'user_id'    => $this->userId,
            'subcon_id'  => $this->subconId,
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Menu, izin, dan hibahnya dipasang dari sumber yang sama dengan
        // produksi, bukan disalin ulang di sini.
        (new AccessMapInstaller($this->db))->install();
    }

    protected function tearDown(): void
    {
        $this->bersihkan();
        parent::tearDown();
    }

    private function bersihkan(): void
    {
        $this->db->query(
            'DELETE FROM subcon_users WHERE user_id IN (SELECT id FROM users WHERE username LIKE ?)',
            [self::TANDA . '%'],
        );
        $this->db->query('DELETE FROM users WHERE username LIKE ?', [self::TANDA . '%']);
        $this->db->query(
            'DELETE FROM role_permissions WHERE role_id IN (SELECT id FROM roles WHERE name LIKE ?)',
            [self::TANDA . '%'],
        );
        $this->db->query('DELETE FROM roles WHERE name LIKE ?', [self::TANDA . '%']);
        $this->db->query('DELETE FROM main_product_details WHERE subcon_id IN (SELECT id FROM subcons WHERE code LIKE ?)', [self::TANDA . '%']);
        $this->db->query('DELETE FROM subcons WHERE code LIKE ?', [self::TANDA . '%']);
    }

    /**
     * Sesi seperti yang dibuat `Auth::login()`.
     *
     * `isLoggedIn` wajib: itulah satu-satunya yang diperiksa `AuthFilter`, dan
     * tanpanya setiap permintaan dijawab pengalihan ke layar login — bukan
     * halaman yang hendak diuji.
     *
     * @return array<string, mixed>
     */
    private function sesi(): array
    {
        return [
            'user_id'    => $this->userId,
            'isLoggedIn' => true,
            'role'       => self::TANDA . 'admin',
            'main'       => 1,
        ];
    }

    public function testLayarAnggotaCompanyTerbuka(): void
    {
        $hasil = $this->withSession($this->sesi())
            ->get('dashboard/subcon/' . $this->subconCode . '/users');

        $hasil->assertStatus(200);
        $hasil->assertSee('Company Users Management');
    }

    public function testKotakCentangAnggotaCompanyMemakaiIdBarisYangBenar(): void
    {
        $hasil = $this->withSession($this->sesi())
            ->get('dashboard/subcon/' . $this->subconCode . '/users');

        preg_match_all('/class="bulk-check" value="(\d+)"/', $hasil->getBody(), $cocok);
        $terpasang = array_map('intval', $cocok[1]);
        sort($terpasang);

        $nyata = array_map('intval', array_column(
            $this->db->table('subcon_users')->select('id')->where('subcon_id', $this->subconId)->get()->getResultArray(),
            'id',
        ));
        sort($nyata);

        $this->assertNotSame([], $nyata, 'Fixture tidak menghasilkan satu pun anggota company.');

        // Nilai kotak centang inilah yang dikirim ke `BulkUpdateService::apply()`
        // sebagai primary key. Kalau ia bukan `subcon_users.id`, ubah-massal akan
        // mengenai baris yang salah — atau tidak mengenai apa pun.
        $this->assertSame($nyata, $terpasang);
    }

    public function testLayarMatriksUserKeCompanyTerbuka(): void
    {
        $hasil = $this->withSession($this->sesi())->get('bulk-edit/link/subcon_users');

        $hasil->assertStatus(200);
        $hasil->assertSee('User ke Company');
        $this->assertStringContainsString('name="left_ids[]"', $hasil->getBody());
        $this->assertStringContainsString('name="right_ids[]"', $hasil->getBody());
    }

    public function testLayarMatriksProdukKeCompanyTerbuka(): void
    {
        $hasil = $this->withSession($this->sesi())->get('bulk-edit/link/main_product_details');

        $hasil->assertStatus(200);
        $hasil->assertSee('Produk ke Company');
    }

    public function testTombolKembaliPadaMatriksPunyaTujuan(): void
    {
        foreach (['subcon_users', 'main_product_details'] as $pivot) {
            $hasil = $this->withSession($this->sesi())->get('bulk-edit/link/' . $pivot);

            preg_match('/<a href="([^"]*)"[^>]*>\s*<i class="fa fa-list">/', $hasil->getBody(), $cocok);

            $this->assertNotSame(
                '',
                $cocok[1] ?? '',
                sprintf('Tombol "Kembali ke Daftar" pada matriks %s tidak menuju ke mana pun.', $pivot),
            );
        }
    }

    public function testPivotTidakDikenalDialihkanBukanError(): void
    {
        $hasil = $this->withSession($this->sesi())->get('bulk-edit/link/entah-apa');

        $hasil->assertRedirect();
    }
}
