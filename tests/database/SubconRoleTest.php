<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\SubconRole;
use App\Services\CompanyScopeService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §3, §4, §5, §114, §141, §149.
 *
 * Tiga migration berturut-turut memberikan hak kepada `role_type = 'PRINCIPAL'`,
 * dan ketiganya menemukan hal yang sama: **tidak satu pun role berjenis itu.**
 * Haknya menggantung tanpa pemilik, dan hanya SUPER_ADMIN yang dapat menyetujui
 * apa pun.
 *
 * Sebabnya bukan data yang kurang, melainkan tempat yang salah dicari.
 * Kedudukan bukan milik role — role menyatakan APA PEKERJAAN seseorang,
 * kedudukan menyatakan DI PIHAK MANA ia berdiri. Penandanya sudah ada sejak
 * lama: `subcons.main = 1`.
 *
 * Yang dikunci di berkas ini:
 *
 *   - kedudukan diturunkan dari perusahaan, dan seorang QC dapat berdiri di
 *     kedua pihak dengan arti yang berbeda;
 *   - pengguna tanpa perusahaan BUKAN penerima kerja — ia tidak diketahui, dan
 *     yang tidak diketahui gagal tertutup (§149);
 *   - hak sisi pemberi kerja tidak bocor ke role yang punya pengguna di luar
 *     subcon utama (§5).
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class SubconRoleTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $mainSubconId;
    private int $plainSubconId;
    private int $qcRoleId;
    private int $mainUserId;
    private int $plainUserId;
    private int $homelessUserId;
    private ?int $previousMainId = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
    }

    protected function tearDown(): void
    {
        session()->remove('user_id');
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------- §3: penandanya bernama

    public function testTheMainFlagBecomesANamedPosition(): void
    {
        $this->assertSame(SubconRole::PEMBERI_KERJA, SubconRole::fromMainFlag(1));
        $this->assertSame(SubconRole::PENERIMA_KERJA, SubconRole::fromMainFlag(0));

        // `main` bertipe INTEGER pada skema ini, dan kolomnya boleh NULL.
        $this->assertSame(SubconRole::PENERIMA_KERJA, SubconRole::fromMainFlag(null));
    }

    public function testOnlyTheWorkGiverIsPrincipal(): void
    {
        $this->assertTrue(SubconRole::PEMBERI_KERJA->isPrincipal());
        $this->assertFalse(SubconRole::PENERIMA_KERJA->isPrincipal());
    }

    // ------------------------------------------ §4: kedudukan dari perusahaan

    /**
     * Inti perubahan ini: pengguna di subcon utama BERDIRI di pihak pemberi
     * kerja, apa pun rolenya. Sebelumnya `isPrincipal()` selalu false, karena
     * ia mencari `role_type` yang tidak pernah ada.
     */
    public function testAUserAtTheMainCompanyIsPrincipalRegardlessOfRole(): void
    {
        $scope = $this->scopeFor($this->mainUserId);

        $this->assertSame(SubconRole::PEMBERI_KERJA, $scope->subconRole());
        $this->assertTrue($scope->isPrincipal(), 'Pengguna di subcon utama harus berdiri di pihak pemberi kerja.');
        $this->assertTrue($scope->canSeeAllSubcons());
    }

    /**
     * Role yang SAMA di subcon biasa berdiri di pihak yang berbeda — dan itulah
     * sebabnya kedudukan tidak boleh disimpan pada role.
     *
     * Keduanya QC: yang di pihak pemberi kerja memeriksa barang MASUK, yang di
     * pihak penerima memeriksa hasil pekerjaannya sendiri.
     */
    public function testTheSameRoleAtAPlainSubconIsNotPrincipal(): void
    {
        $scope = $this->scopeFor($this->plainUserId);

        $this->assertSame(SubconRole::PENERIMA_KERJA, $scope->subconRole());
        $this->assertFalse($scope->isPrincipal());
        $this->assertFalse($scope->canSeeAllSubcons(), '§5: penerima kerja hanya melihat datanya sendiri.');
    }

    /**
     * §149: pengguna tanpa perusahaan BUKAN penerima kerja — kedudukannya tidak
     * diketahui. Menyamakan "tidak diketahui" dengan "penerima kerja" akan
     * memberinya kedudukan yang tidak pernah ditetapkan siapa pun.
     */
    public function testAUserWithoutACompanyHasNoPositionAtAll(): void
    {
        $scope = $this->scopeFor($this->homelessUserId);

        $this->assertNull($scope->subconRole(), 'Tanpa perusahaan, kedudukannya tidak diketahui.');
        $this->assertFalse($scope->isPrincipal(), 'Gagal tertutup, bukan gagal terbuka.');
    }

    // ------------------------------------------------ §5: haknya tidak bocor

    /**
     * Test terpenting di berkas ini.
     *
     * `role_permissions` memberi hak kepada ROLE, bukan kepada pengguna. Satu
     * saja penggunanya berada di subcon lain, maka memberi hak kepada rolenya
     * berarti memberikan hak pemberi kerja kepada penerima kerja — persis
     * kebocoran lintas perusahaan yang §5 larang.
     */
    public function testARoleWithAnyUserOutsideTheMainCompanyIsNotGranted(): void
    {
        $qualifying = $this->rolesEntirelyAtMainCompany();

        $this->assertNotContains(
            $this->qcRoleId,
            $qualifying,
            'Role yang punya pengguna di subcon biasa tidak boleh menerima hak pemberi kerja.',
        );
    }

    /** Role yang seluruh penggunanya di subcon utama memang memenuhi syarat. */
    public function testARoleEntirelyAtTheMainCompanyQualifies(): void
    {
        // Pindahkan pengguna subcon biasa ke subcon utama, sehingga seluruh
        // pengguna role ini berada di sana.
        db_connect()->table('subcon_users')
            ->where('user_id', $this->plainUserId)
            ->update(['subcon_id' => $this->mainSubconId]);

        // Pengguna tanpa perusahaan tetap menggagalkan syaratnya — dan itu
        // disengaja, jadi ia dipindahkan juga.
        db_connect()->table('subcon_users')->insert([
            'user_id'   => $this->homelessUserId,
            'subcon_id' => $this->mainSubconId,
        ]);

        $this->assertContains($this->qcRoleId, $this->rolesEntirelyAtMainCompany());
    }

    /**
     * Pengguna yang tidak terdaftar di subcon mana pun ikut menggagalkan
     * syaratnya: kedudukannya tidak diketahui, dan yang tidak diketahui tidak
     * boleh diperlakukan sebagai pemberi kerja.
     */
    public function testAUserWithoutACompanyDisqualifiesTheWholeRole(): void
    {
        db_connect()->table('subcon_users')
            ->where('user_id', $this->plainUserId)
            ->update(['subcon_id' => $this->mainSubconId]);

        // `homelessUserId` sengaja dibiarkan tanpa subcon.
        $this->assertNotContains($this->qcRoleId, $this->rolesEntirelyAtMainCompany());
    }

    // ---------------------------------------------------------------- layar

    /**
     * Subcon biasa dulu tidak diberi tanda apa pun, sehingga "penerima kerja"
     * dan "belum ditentukan" terlihat sama persis di layar (§149).
     */
    public function testBothPositionsAreNamedOnScreen(): void
    {
        $this->assertSame('Pemberi Kerja', SubconRole::PEMBERI_KERJA->label());
        $this->assertSame('Penerima Kerja', SubconRole::PENERIMA_KERJA->label());
        $this->assertNotSame(
            SubconRole::PEMBERI_KERJA->description(),
            SubconRole::PENERIMA_KERJA->description(),
            'Keterangannya harus menjelaskan bedanya, bukan mengulang namanya.',
        );
    }

    // ------------------------------------------------------------- bantuan

    /**
     * Salinan persis syarat yang dipakai migration `GrantPrincipalByCompany`.
     *
     * @return list<int>
     */
    private function rolesEntirelyAtMainCompany(): array
    {
        $rows = db_connect()->query(
            "SELECT u.role_id
               FROM users u
               LEFT JOIN subcon_users su ON su.user_id = u.id
               LEFT JOIN subcons s       ON s.id = su.subcon_id
              WHERE u.deleted_at IS NULL
              GROUP BY u.role_id
             HAVING COUNT(*) = COUNT(*) FILTER (WHERE s.main = 1)"
        )->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['role_id'], $rows);
    }

    private function scopeFor(int $userId): CompanyScopeService
    {
        session()->set('user_id', $userId);

        // Instance baru: `resolve()` menyimpan hasilnya, jadi memakai ulang
        // instance akan menjawab untuk pengguna sebelumnya.
        return new CompanyScopeService(service('logger'));
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        // §3: hanya satu perusahaan utama. Yang ada dipinjam sementara supaya
        // test tidak bergantung pada data produksi.
        $existingMain = $db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');
        $this->previousMainId = $existingMain === null ? null : (int) $existingMain['id'];

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 0]);
        }

        $db->table('subcons')->insert([
            'code' => 'SRTEST-IRC', 'name' => 'SRTEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'SRTEST-SC', 'name' => 'SRTEST Subcon', 'main' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->plainSubconId = (int) $db->insertID();

        // Satu role QC dipakai bersama oleh pengguna di kedua pihak — persis
        // keadaan yang membuat kedudukan tidak boleh disimpan pada role.
        $db->table('roles')->insert([
            'name' => 'SRTEST-QC', 'role_type' => 'QC',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->qcRoleId = (int) $db->insertID();

        foreach (['SRTEST-main', 'SRTEST-plain', 'SRTEST-homeless'] as $username) {
            $db->table('users')->insert([
                'role_id'  => $this->qcRoleId,
                'username' => $username,
                'email'    => $username . '@example.test',
                'password' => 'x',
                'telp'     => '0',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $userIds[] = (int) $db->insertID();
        }
        [$this->mainUserId, $this->plainUserId, $this->homelessUserId] = $userIds;

        $db->table('subcon_users')->insert(['user_id' => $this->mainUserId, 'subcon_id' => $this->mainSubconId]);
        $db->table('subcon_users')->insert(['user_id' => $this->plainUserId, 'subcon_id' => $this->plainSubconId]);
        // `homelessUserId` sengaja tidak didaftarkan di subcon mana pun.
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM subcon_users WHERE user_id IN (SELECT id FROM users WHERE username LIKE 'SRTEST-%')");
        $db->query("DELETE FROM role_permissions WHERE role_id IN (SELECT id FROM roles WHERE name LIKE 'SRTEST-%')");
        $db->query("DELETE FROM users WHERE username LIKE 'SRTEST-%'");
        $db->query("DELETE FROM roles WHERE name LIKE 'SRTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'SRTEST-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
