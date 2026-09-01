<?php

declare(strict_types=1);

namespace Tests\Database;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\CompanyPermissions;

/**
 * AUDIT_AND_REFACTOR.md §4, §5, §45, §51, §57, §58, §114, §141.
 *
 * Port 29 memplot kedudukan ke `role_permissions` lewat migration, dan itu
 * menutup masalah "hak tanpa pemilik". Tetapi pemberian itu **snapshot**:
 * migration berjalan sekali, sedangkan keanggotaan perusahaan dapat berubah
 * setiap saat.
 *
 * Lubangnya persis ini — dan test pertama di bawah adalah yang membuktikannya:
 *
 *     hari ini   role `sisi-IRC` seluruh penggunanya di subcon utama → diberi hak
 *     besok      seorang pengguna subcon biasa diberi role yang sama
 *     akibatnya  ia memegang `material_requests.approve` atas SELURUH subcon,
 *                dan tidak ada satu pun yang memeriksa ulang
 *
 * Hak menempel pada ROLE; kedudukan menempel pada PERUSAHAAN. Keduanya dapat
 * berpisah kapan saja, jadi kedudukan diperiksa pada saat izin DIPAKAI.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class CompanyPermissionTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $mainSubconId;
    private int $plainSubconId;
    private int $roleId;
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

    // -------------------------------------------------- lubang yang ditutup

    /**
     * Test terpenting di berkas ini.
     *
     * Dua pengguna, role yang SAMA, hak role yang sama persis. Yang membedakan
     * hanya perusahaannya — dan itu harus cukup untuk membedakan jawabannya.
     *
     * Sebelum gerbang ini ada, keduanya menjawab `true`: seorang pengguna subcon
     * biasa yang diberi role sisi IRC memegang hak menyetujui atas SELURUH
     * subcon.
     */
    public function testTheSameRoleGivesApprovalOnlyAtTheWorkGiver(): void
    {
        $this->grant('material_requests', 'approve');

        session()->set('user_id', $this->mainUserId);
        $this->assertTrue(user_permission('material_requests.approve'), 'Pemberi kerja harus dapat menyetujui.');

        session()->set('user_id', $this->plainUserId);
        $this->assertFalse(
            user_permission('material_requests.approve'),
            '§114: penerima kerja tidak boleh menyetujui permintaannya sendiri.',
        );
    }

    /**
     * §149: pengguna tanpa perusahaan gagal TERTUTUP. Kedudukannya tidak
     * diketahui, dan yang tidak diketahui tidak diperlakukan sebagai pemberi
     * kerja.
     */
    public function testAUserWithoutACompanyIsRefused(): void
    {
        $this->grant('material_requests', 'approve');

        session()->set('user_id', $this->homelessUserId);

        $this->assertFalse(user_permission('material_requests.approve'));
    }

    /**
     * Gerbang perusahaan MENYEMPITKAN, tidak pernah memperluas. Tanpa hak role,
     * berdiri di pihak pemberi kerja pun tidak memberi apa-apa.
     */
    public function testTheCompanyGateNeverGrantsWhatTheRoleDoesNotHave(): void
    {
        // Sengaja tidak diberi hak role apa pun.
        session()->set('user_id', $this->mainUserId);

        $this->assertFalse(
            user_permission('material_requests.approve'),
            'Kedudukan tidak boleh menggantikan hak role — keduanya diperlukan.',
        );
    }

    /**
     * Izin yang bukan sisi pemberi kerja tidak ikut tergerbang. Penerima kerja
     * tetap mencatat pengeluaran materialnya sendiri (§42).
     */
    public function testOrdinaryPermissionsAreUnaffectedAtAPlainSubcon(): void
    {
        $this->grant('material_issues', 'create');

        session()->set('user_id', $this->plainUserId);

        $this->assertTrue(
            user_permission('material_issues.create'),
            'Gerbang hanya berlaku bagi izin sisi pemberi kerja, bukan seluruhnya.',
        );
    }

    // ------------------------------------------- daftar izin sisi pemberi kerja

    public function testTheDecisionPermissionsAreDeclaredPrincipalOnly(): void
    {
        $config = config(CompanyPermissions::class);

        foreach (['material_requests.approve', 'quality_workflows.edit', 'deliveryproducts.process'] as $permission) {
            $this->assertTrue($config->isPrincipalOnly($permission), $permission . ' harus sisi pemberi kerja.');
        }
    }

    /**
     * Daftarnya sengaja pendek: hanya izin yang spesifikasinya sendiri
     * menetapkan pemiliknya. Menggerbang yang lain adalah tebakan, dan tebakan
     * pada hak akses berakhir sebagai orang yang terkunci tanpa sebab (§149).
     */
    public function testEverydayPermissionsAreNotPrincipalOnly(): void
    {
        $config = config(CompanyPermissions::class);

        foreach ([
            'material_requests.create',
            'material_requests.view',
            'material_issues.create',
            'quality_workflows.view',
            // Retur berjalan DUA ARAH sejak port 25: material dikonfirmasi IRC,
            // barang jadi dikonfirmasi subcon. Menggerbangnya ke satu sisi akan
            // memutus separuh alurnya.
            'retur.process',
        ] as $permission) {
            $this->assertFalse($config->isPrincipalOnly($permission), $permission . ' tidak boleh tergerbang.');
        }
    }

    /**
     * Setiap izin yang didaftarkan harus benar-benar ada. Salah ketik di daftar
     * ini tidak menimbulkan galat apa pun — ia hanya diam-diam tidak menjaga
     * apa-apa, dan itu jenis kegagalan yang paling lama tidak ketahuan.
     */
    public function testEveryDeclaredPermissionActuallyExists(): void
    {
        $db = db_connect();

        foreach (config(CompanyPermissions::class)->principalOnly as $permission) {
            [$menuCode, $name] = explode('.', $permission);

            $found = $db->table('permissions p')
                ->join('menus m', 'm.id = p.menu_id')
                ->where('m.code', $menuCode)
                ->where('p.name', $name)
                ->countAllResults();

            $this->assertSame(1, $found, "Izin {$permission} tidak ada; gerbangnya tidak menjaga apa pun.");
        }
    }

    // ------------------------------------------------------------- bantuan

    private function grant(string $menuCode, string $permission): void
    {
        $db = db_connect();

        $row = $db->table('permissions p')
            ->select('p.id')
            ->join('menus m', 'm.id = p.menu_id')
            ->where('m.code', $menuCode)
            ->where('p.name', $permission)
            ->get()->getFirstRow('array');

        $this->assertNotNull($row, "Izin {$menuCode}.{$permission} belum ada di database.");

        $db->query(
            'INSERT INTO role_permissions (role_id, permission_id, created_at, updated_at)
             VALUES (?, ?, NOW(), NOW()) ON CONFLICT DO NOTHING',
            [$this->roleId, (int) $row['id']],
        );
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
            'code' => 'CPTEST-IRC', 'name' => 'CPTEST IRC', 'main' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mainSubconId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'CPTEST-SC', 'name' => 'CPTEST Subcon', 'main' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->plainSubconId = (int) $db->insertID();

        // Satu role dipakai bersama pengguna di kedua pihak — persis keadaan
        // yang membuat pemberian berbasis role saja tidak cukup.
        $db->table('roles')->insert([
            'name' => 'CPTEST-ROLE', 'role_type' => 'QC',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->roleId = (int) $db->insertID();

        foreach (['CPTEST-main', 'CPTEST-plain', 'CPTEST-homeless'] as $username) {
            $db->table('users')->insert([
                'role_id'  => $this->roleId,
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

        $db->query("DELETE FROM subcon_users WHERE user_id IN (SELECT id FROM users WHERE username LIKE 'CPTEST-%')");
        $db->query("DELETE FROM role_permissions WHERE role_id IN (SELECT id FROM roles WHERE name LIKE 'CPTEST-%')");
        $db->query("DELETE FROM users WHERE username LIKE 'CPTEST-%'");
        $db->query("DELETE FROM roles WHERE name LIKE 'CPTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'CPTEST-%'");

        if ($this->previousMainId !== null) {
            $db->table('subcons')->where('id', $this->previousMainId)->update(['main' => 1]);
            $this->previousMainId = null;
        }
    }
}
