<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Services\CompanyScopeService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §4, §5 — temuan audit C-04.
 *
 * Penyaringan yang ada saat ini hanya diterapkan pada DAFTAR
 * (`if (session()->get('main') == 0)`) dan tidak pada akses berbasis ID,
 * sehingga dokumen subcon lain dapat diambil hanya dengan menebak ID.
 *
 * Service ini juga membaca hak akses dari DATABASE, bukan dari session yang
 * hanya diisi sekali saat login.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database
 * test — rangkaian migration jalur ini butuh urutan migrate → seed → migrate.
 *
 * @internal
 */
final class CompanyScopeServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    /** @var array<string,int> */
    private array $subconIds = [];

    /** @var array<string,int> */
    private array $roleIds = [];

    /** @var array<string,int> */
    private array $userIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFixtures();
    }

    protected function tearDown(): void
    {
        session()->destroy();
        $this->clearFixtures();
        parent::tearDown();
    }

    private function scopeFor(string $userKey): CompanyScopeService
    {
        session()->set('user_id', $this->userIds[$userKey]);

        return new CompanyScopeService(service('logger'));
    }

    // ------------------------------------------------------------------- peran

    public function testSubconUserIsScopedToOwnSubcon(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->assertSame(CompanyScopeService::ROLE_SUBCON, $scope->roleType());
        $this->assertFalse($scope->canSeeAllSubcons());
        $this->assertSame([$this->subconIds['A']], $scope->accessibleSubconIds());
    }

    /**
     * §4: pengguna di perusahaan induk (`subcons.main = 1`) melihat semua.
     * Inilah cara jalur ini memodelkan PT IRC.
     */
    public function testMainCompanyUserSeesAllSubcons(): void
    {
        $scope = $this->scopeFor('irc');

        $this->assertTrue($scope->isMainCompany());
        $this->assertTrue($scope->canSeeAllSubcons());
        $this->assertNull($scope->accessibleSubconIds(), 'null berarti seluruh subcon');
    }

    public function testSuperAdminSeesAllSubcons(): void
    {
        $scope = $this->scopeFor('admin');

        $this->assertSame(CompanyScopeService::ROLE_SUPER_ADMIN, $scope->roleType());
        $this->assertTrue($scope->canSeeAllSubcons());
    }

    /**
     * Pengguna QC tetap dibatasi subcon-nya, sama seperti SUBCON (§4).
     */
    public function testQcUserIsScopedLikeSubcon(): void
    {
        $scope = $this->scopeFor('qcA');

        $this->assertSame(CompanyScopeService::ROLE_QC, $scope->roleType());
        $this->assertTrue($scope->isSubcon());
        $this->assertFalse($scope->canSeeAllSubcons());
        $this->assertSame([$this->subconIds['A']], $scope->accessibleSubconIds());
    }

    // ---------------------------------------------------------------- isolasi

    /**
     * Inti temuan C-04.
     */
    public function testSubconCannotAccessAnotherSubconData(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->assertTrue($scope->allowsSubcon($this->subconIds['A']));
        $this->assertFalse($scope->allowsSubcon($this->subconIds['B']));
    }

    public function testAssertSubconThrowsForForeignSubcon(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->expectException(BusinessRuleException::class);
        $scope->assertSubcon($this->subconIds['B']);
    }

    public function testMainCompanyMayAccessEverySubcon(): void
    {
        $scope = $this->scopeFor('irc');

        $this->assertTrue($scope->allowsSubcon($this->subconIds['A']));
        $this->assertTrue($scope->allowsSubcon($this->subconIds['B']));
    }

    /**
     * Menutup rute PDF yang sebelumnya terbuka untuk anonim (C-03).
     */
    public function testAnonymousUserIsDeniedEverything(): void
    {
        session()->remove('user_id');
        $scope = new CompanyScopeService(service('logger'));

        $this->assertSame(CompanyScopeService::ROLE_GUEST, $scope->roleType());
        $this->assertFalse($scope->canSeeAllSubcons());
        $this->assertSame([], $scope->accessibleSubconIds());
        $this->assertFalse($scope->allowsSubcon($this->subconIds['A']));
    }

    /**
     * Gagal tertutup: pengguna tanpa keanggotaan subcon tidak melihat apa pun.
     */
    public function testUserWithoutSubconMembershipSeesNothing(): void
    {
        $scope = $this->scopeFor('orphan');

        $this->assertSame([], $scope->accessibleSubconIds());
        $this->assertFalse($scope->allowsSubcon($this->subconIds['A']));
        $this->assertFalse($scope->allowsSubcon(null));
    }

    /**
     * Keanggotaan ganda tidak dapat diselesaikan otomatis, jadi diperlakukan
     * sebagai tidak berhak — bukan ditebak salah satunya (§149).
     */
    public function testAmbiguousMembershipDeniesInsteadOfGuessing(): void
    {
        db_connect()->table('subcon_users')->insert([
            'user_id'   => $this->userIds['subconA'],
            'subcon_id' => $this->subconIds['B'],
            'status'    => 'active',
        ]);

        $scope = $this->scopeFor('subconA');

        $this->assertSame([], $scope->accessibleSubconIds());
        $this->assertFalse($scope->allowsSubcon($this->subconIds['A']));
        $this->assertFalse($scope->allowsSubcon($this->subconIds['B']));
    }

    public function testNullSubconIsDeniedForScopedUser(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->assertFalse($scope->allowsSubcon(null));
    }

    /**
     * Hak akses dibaca dari database, bukan dari session. Session yang
     * mengklaim `main = 1` tidak boleh memperluas akses.
     */
    public function testSessionCannotEscalateScope(): void
    {
        $scope = $this->scopeFor('subconA');

        session()->set('main', 1);
        session()->set('subcon_id', $this->subconIds['B']);
        $scope->forgetResolved();

        $this->assertFalse($scope->canSeeAllSubcons(), 'Nilai session tidak boleh memperluas akses.');
        $this->assertFalse($scope->allowsSubcon($this->subconIds['B']));
        $this->assertSame([$this->subconIds['A']], $scope->accessibleSubconIds());
    }

    // ------------------------------------------------------- penyaringan query

    public function testApplySubconFilterLimitsQueryToOwnRows(): void
    {
        $this->seedTransactions();

        $builder = db_connect()->table('transactions');
        $this->scopeFor('subconA')->applySubconFilter($builder);

        $rows = $builder->like('code', 'SCOPETEST-')->get()->getResultArray();

        $this->assertCount(1, $rows);
        $this->assertSame('SCOPETEST-A', $rows[0]['code']);
    }

    public function testApplySubconFilterIsTransparentForMainCompany(): void
    {
        $this->seedTransactions();

        $builder = db_connect()->table('transactions');
        $this->scopeFor('irc')->applySubconFilter($builder);

        $this->assertCount(2, $builder->like('code', 'SCOPETEST-')->get()->getResultArray());
    }

    public function testApplySubconFilterReturnsNothingForUnresolvedScope(): void
    {
        $this->seedTransactions();

        $builder = db_connect()->table('transactions');
        $this->scopeFor('orphan')->applySubconFilter($builder);

        $this->assertCount(0, $builder->like('code', 'SCOPETEST-')->get()->getResultArray());
    }

    // ---------------------------------------------- perlindungan tingkat DB

    public function testDatabaseRejectsUnknownRoleType(): void
    {
        $this->expectException(\Throwable::class);

        db_connect()->table('roles')->insert([
            'name'      => 'SCOPETEST-bogus',
            'role_type' => 'TUKANG_KEBUN',
        ]);
    }

    // ------------------------------------------------------------------ fixtures

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        // Perusahaan induk (main = 1) dan dua subcon biasa.
        foreach (['IRC' => 1, 'A' => 0, 'B' => 0] as $key => $main) {
            $db->table('subcons')->insert([
                'code'       => "SCOPETEST-{$key}",
                'name'       => "Scope Test {$key}",
                'main'       => $main,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->subconIds[$key] = (int) $db->insertID();
        }

        foreach ([
            'admin'  => CompanyScopeService::ROLE_SUPER_ADMIN,
            'subcon' => CompanyScopeService::ROLE_SUBCON,
            'qc'     => CompanyScopeService::ROLE_QC,
        ] as $key => $roleType) {
            $db->table('roles')->insert([
                'name'       => "SCOPETEST-{$key}",
                'role_type'  => $roleType,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->roleIds[$key] = (int) $db->insertID();
        }

        $users = [
            'admin'   => ['role' => 'admin',  'subcon' => 'IRC'],
            'irc'     => ['role' => 'subcon', 'subcon' => 'IRC'],
            'subconA' => ['role' => 'subcon', 'subcon' => 'A'],
            'subconB' => ['role' => 'subcon', 'subcon' => 'B'],
            'qcA'     => ['role' => 'qc',     'subcon' => 'A'],
            'orphan'  => ['role' => 'subcon', 'subcon' => null],
        ];

        foreach ($users as $key => $spec) {
            $db->table('users')->insert([
                'role_id'    => $this->roleIds[$spec['role']],
                'username'   => "scopetest_{$key}",
                'email'      => "scopetest_{$key}@example.test",
                'password'   => password_hash('irrelevant', PASSWORD_DEFAULT),
                'telp'       => '0',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->userIds[$key] = (int) $db->insertID();

            if ($spec['subcon'] !== null) {
                $db->table('subcon_users')->insert([
                    'user_id'   => $this->userIds[$key],
                    'subcon_id' => $this->subconIds[$spec['subcon']],
                    'status'    => 'active',
                ]);
            }
        }
    }

    private function seedTransactions(): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach (['A', 'B'] as $key) {
            $db->table('transactions')->insert([
                'code'       => "SCOPETEST-{$key}",
                'name_sj'    => '0',
                'subcon_id'  => $this->subconIds[$key],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM transactions WHERE code LIKE 'SCOPETEST-%'");
        $db->query("DELETE FROM subcon_users WHERE user_id IN (SELECT id FROM users WHERE username LIKE 'scopetest\\_%')");
        $db->query("DELETE FROM users WHERE username LIKE 'scopetest\\_%'");
        $db->query("DELETE FROM roles WHERE name LIKE 'SCOPETEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'SCOPETEST-%'");
    }
}
