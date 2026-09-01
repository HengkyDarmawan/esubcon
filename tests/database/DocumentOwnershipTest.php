<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Services\CompanyScopeService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §5, §63 — port 37.
 *
 * `CompanyScopeService` sudah benar sejak port 3, dan justru itulah masalahnya:
 * `assertSubcon()` dan `applySubconFilter()` — dua primitif terkuatnya — punya
 * **nol call site** di luar service dan testnya sendiri, dan 31 dari 42
 * controller tidak menyebut penjagaannya sama sekali.
 *
 * Sebabnya bukan kelalaian. Untuk memakai `assertSubcon()`, pemanggil harus
 * lebih dulu tahu bagaimana kepemilikan dokumen itu ditelusuri — surat jalan
 * bermuara ke schedule, PO material ke schedule-nya, retur punya dua pihak yang
 * sama-sama berhak. Jawabannya ada, tetapi tersimpan sebagai method privat di
 * `PdfController`; controller lain tidak punya salinannya, jadi mereka tidak
 * memeriksa apa pun.
 *
 * Port 37 memindahkan penelusuran itu ke `CompanyScopeService`, sehingga
 * penjaganya menjadi satu baris di mana pun. Berkas ini mengunci penelusuran
 * tersebut — bila ia salah, seluruh 37 penjaga yang memakainya ikut salah.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class DocumentOwnershipTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    /** @var array<string,int> */
    private array $subconIds = [];

    /** @var array<string,int> */
    private array $userIds = [];

    /** @var array<string,int> */
    private array $docs = [];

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

    // ------------------------------------------------- penelusuran kepemilikan

    public function testAScheduleIsOwnedByItsOwnSubcon(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->assertSame(
            [$this->subconIds['A']],
            $scope->subconsOfDocument('transaction', $this->docs['schedule_A']),
        );
    }

    /** Surat jalan tidak punya kolom subcon sendiri — ia bermuara ke schedule-nya. */
    public function testADeliveryNoteInheritsOwnershipFromItsSchedule(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->assertSame(
            [$this->subconIds['A']],
            $scope->subconsOfDocument('delivery_material', $this->docs['delivery_A']),
        );
    }

    /** PO material bermuara dua tingkat: lewat `purchase_order_id` ke schedule. */
    public function testAMaterialOrderIsTracedTwoLevelsUp(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->assertSame(
            [$this->subconIds['A']],
            $scope->subconsOfDocument('material_order', $this->docs['order_A']),
        );
    }

    /**
     * Retur menyentuh DUA pihak, dan keduanya berhak.
     *
     * Memeriksa satu sisi saja akan menutup dokumen dari pihak yang justru
     * harus menandatanganinya.
     */
    public function testAReturIsOwnedByBothParties(): void
    {
        $scope  = $this->scopeFor('subconA');
        $owners = $scope->subconsOfDocument('retur', $this->docs['retur_AB']);

        $this->assertContains($this->subconIds['A'], $owners);
        $this->assertContains($this->subconIds['B'], $owners);

        $this->assertTrue($this->scopeFor('subconA')->allowsDocument('retur', $this->docs['retur_AB']));
        $this->assertTrue($this->scopeFor('subconB')->allowsDocument('retur', $this->docs['retur_AB']));
    }

    // ------------------------------------------------------------ penjagaannya

    public function testASubconCannotReachAnotherSubconsSchedule(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->assertTrue($scope->allowsDocument('transaction', $this->docs['schedule_A']));
        $this->assertFalse($scope->allowsDocument('transaction', $this->docs['schedule_B']));
    }

    public function testASubconCannotReachAnotherSubconsDeliveryNote(): void
    {
        $scope = $this->scopeFor('subconA');

        $this->assertFalse($scope->allowsDocument('delivery_material', $this->docs['delivery_B']));
    }

    public function testASubconCannotReachAnotherSubconsMaterialOrder(): void
    {
        $this->assertFalse(
            $this->scopeFor('subconA')->allowsDocument('material_order', $this->docs['order_B']),
        );
    }

    public function testThePrincipalReachesEverySubcon(): void
    {
        $scope = $this->scopeFor('irc');

        $this->assertTrue($scope->allowsDocument('transaction', $this->docs['schedule_A']));
        $this->assertTrue($scope->allowsDocument('transaction', $this->docs['schedule_B']));
        $this->assertTrue($scope->allowsDocument('delivery_material', $this->docs['delivery_B']));
    }

    /**
     * Dokumen yang tidak ada tetap tidak boleh "ditemukan", bahkan oleh pemberi
     * kerja — supaya jawabannya tidak dapat dipakai mencacah ID yang valid (§5).
     */
    public function testANonExistentDocumentIsNeverAllowed(): void
    {
        $this->assertFalse($this->scopeFor('irc')->allowsDocument('transaction', 99999999));
        $this->assertFalse($this->scopeFor('subconA')->allowsDocument('transaction', 99999999));
    }

    /**
     * Pengguna yang tidak bernaung di subcon mana pun tidak mendapat apa-apa —
     * gagal tertutup, bukan gagal terbuka.
     */
    public function testAnOrphanUserGetsNothing(): void
    {
        $scope = $this->scopeFor('orphan');

        $this->assertFalse($scope->allowsDocument('transaction', $this->docs['schedule_A']));
        $this->assertFalse($scope->allowsDocument('transaction', $this->docs['schedule_B']));
    }

    /** Jenis dokumen yang tidak dikenal ditolak, bukan dilewatkan diam-diam. */
    public function testAnUnknownDocumentTypeIsRefused(): void
    {
        $this->assertSame([], $this->scopeFor('irc')->subconsOfDocument('tidak_dikenal', 1));
        $this->assertFalse($this->scopeFor('irc')->allowsDocument('tidak_dikenal', 1));
    }

    public function testAssertDocumentThrowsForForeignDocuments(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->scopeFor('subconA')->assertDocument('transaction', $this->docs['schedule_B']);
    }

    /**
     * Setiap jenis dokumen yang dipetakan benar-benar dapat ditelusuri.
     *
     * Sebuah tabel atau kolom yang keliru di peta kepemilikan akan membuat
     * `subconsOfDocument()` mengembalikan daftar kosong — dan daftar kosong
     * berarti DITOLAK. Kekeliruannya karena itu tidak akan terlihat sebagai
     * lubang keamanan, melainkan sebagai dokumen yang mendadak tidak dapat
     * dibuka pemiliknya sendiri.
     */
    public function testEveryMappedDocumentTypeResolvesAgainstItsRealTable(): void
    {
        $reflection = new \ReflectionClass(CompanyScopeService::class);
        $ownership  = $reflection->getConstant('OWNERSHIP');
        $tables     = $reflection->getConstant('OWNERSHIP_TABLE');

        $this->assertIsArray($ownership);
        $this->assertSame(array_keys($ownership), array_keys($tables), 'Peta kepemilikan dan peta tabel tidak sejalan.');

        $db = db_connect();
        foreach ($ownership as $type => $rule) {
            $table = $tables[$type];
            $this->assertTrue($db->tableExists($table), "Tabel {$table} tidak ada.");

            $columns = [];
            if (isset($rule['own'])) {
                $columns[] = $rule['own'];
            } elseif (isset($rule['parties'])) {
                $columns = $rule['parties'];
            } else {
                $columns[] = $rule['via'][0];
                $this->assertArrayHasKey($rule['via'][1], $ownership, "Induk {$rule['via'][1]} tidak dipetakan.");
            }

            foreach ($columns as $column) {
                $this->assertTrue(
                    $db->fieldExists($column, $table),
                    "Kolom {$table}.{$column} tidak ada.",
                );
            }
        }
    }

    // ------------------------------------------------------------- fixtures

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        foreach (['IRC' => 1, 'A' => 0, 'B' => 0] as $key => $main) {
            $db->table('subcons')->insert([
                'code' => "OWNTEST-{$key}", 'name' => "Own Test {$key}", 'main' => $main,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->subconIds[$key] = (int) $db->insertID();
        }

        $db->table('roles')->insert([
            'name' => 'OWNTEST-subcon', 'role_type' => CompanyScopeService::ROLE_SUBCON,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $roleId = (int) $db->insertID();

        foreach (['irc' => 'IRC', 'subconA' => 'A', 'subconB' => 'B', 'orphan' => null] as $key => $subcon) {
            $db->table('users')->insert([
                'role_id' => $roleId, 'username' => "owntest_{$key}",
                'email' => "owntest_{$key}@example.test",
                'password' => password_hash('irrelevant', PASSWORD_DEFAULT),
                'telp' => '0', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->userIds[$key] = (int) $db->insertID();

            if ($subcon !== null) {
                $db->table('subcon_users')->insert([
                    'user_id'   => $this->userIds[$key],
                    'subcon_id' => $this->subconIds[$subcon],
                    'status'    => 'active',
                ]);
            }
        }

        // Satu rantai dokumen per subcon: schedule → PO material → surat jalan.
        foreach (['A', 'B'] as $key) {
            $db->table('transactions')->insert([
                'code' => "OWNTEST-SCH-{$key}", 'name_sj' => '0', 'date' => '2026-08-01',
                'subcon_id' => $this->subconIds[$key], 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->docs["schedule_{$key}"] = (int) $db->insertID();

            $db->table('material_orders')->insert([
                'order_number'      => "OWNTEST-MO-{$key}",
                'purchase_order_id' => $this->docs["schedule_{$key}"],
                'order_date'        => '2026-08-01',
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $this->docs["order_{$key}"] = (int) $db->insertID();

            $db->table('delivery_materials')->insert([
                'code' => "OWNTEST-DLV-{$key}", 'date' => '2026-08-01',
                'transaction_id' => $this->docs["schedule_{$key}"], 'status' => 'pending',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->docs["delivery_{$key}"] = (int) $db->insertID();
        }

        // Retur dari A ke B — dua pihak, keduanya berhak.
        $db->table('returs')->insert([
            'code'           => 'OWNTEST-RTR',
            'date'           => '2026-08-01',
            'direction'      => 'MATERIAL_TO_IRC',
            'from_subcon_id' => $this->subconIds['A'],
            'to_subcon_id'   => $this->subconIds['B'],
            'status'         => 'draft',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $this->docs['retur_AB'] = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM returs WHERE code LIKE 'OWNTEST-%'");
        $db->query("DELETE FROM delivery_materials WHERE code LIKE 'OWNTEST-%'");
        $db->query("DELETE FROM material_orders WHERE order_number LIKE 'OWNTEST-%'");
        $db->query("DELETE FROM transactions WHERE code LIKE 'OWNTEST-%'");
        $db->query("DELETE FROM subcon_users WHERE user_id IN (SELECT id FROM users WHERE username LIKE 'owntest_%')");
        $db->query("DELETE FROM users WHERE username LIKE 'owntest_%'");
        $db->query("DELETE FROM roles WHERE name LIKE 'OWNTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'OWNTEST-%'");
    }
}
