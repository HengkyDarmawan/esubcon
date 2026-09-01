<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Support\ServiceFactory;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §5, §85, §87 — port 40.
 *
 * Port 37 memasang 41 penjaga kepemilikan, dan seluruhnya bertumpu pada satu
 * hal: `subcon_id` benar-benar terisi. Baris tanpa pemilik lolos dari
 * `whereIn('subcon_id', $allowed)` — bukan karena penjaganya salah, melainkan
 * karena tidak ada nilai yang dapat dibandingkan. Ia menjadi baris yang tidak
 * terlihat oleh siapa pun, termasuk pemiliknya sendiri.
 *
 * Empat tabel warisan masih membolehkannya NULL sampai port ini. Saat migration
 * dipasang, **nol baris** yang NULL — jendela yang menyempit seiring data
 * bertambah, dan karena itu ditutup sekarang.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class OwnerRequiredTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    /** @var list<string> */
    private const SCOPED = [
        'transactions',
        'main_product_details',
        'materials',
        'products',
    ];

    protected function tearDown(): void
    {
        db_connect()->query("DELETE FROM materials WHERE code LIKE 'ORTEST-%'");
        parent::tearDown();
    }

    /** Keempat tabel operasional menolak baris tanpa pemilik. */
    public function testScopedTablesRejectRowsWithoutAnOwner(): void
    {
        $db      = db_connect();
        $nullable = [];

        foreach (self::SCOPED as $table) {
            $row = $db->query(
                "SELECT is_nullable FROM information_schema.columns
                 WHERE table_schema='public' AND table_name = ? AND column_name='subcon_id'",
                [$table],
            )->getFirstRow('array');

            if ($row !== null && $row['is_nullable'] === 'YES') {
                $nullable[] = $table;
            }
        }

        $this->assertSame(
            [],
            $nullable,
            "Kolom kepemilikan kembali membolehkan NULL (§5, §85).\n"
            . "Baris tanpa pemilik tidak terlihat oleh penjagaan §5 mana pun:\n"
            . implode("\n", $nullable),
        );
    }

    /** Dan database benar-benar menolaknya, bukan sekadar mendeklarasikannya. */
    public function testInsertingAnOwnerlessMaterialIsRefused(): void
    {
        $this->expectException(DatabaseException::class);

        db_connect()->table('materials')->insert([
            'code'       => 'ORTEST-YATIM',
            'name'       => 'Material tanpa pemilik',
            'quantity'   => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Tabel yang lahir sejak port 13 memang sudah begini sejak awal. */
    public function testNewerTablesWereAlreadyRequiringAnOwner(): void
    {
        $db = db_connect();

        foreach (['material_requests', 'material_issues', 'material_returns'] as $table) {
            if (! $db->tableExists($table)) {
                continue;
            }

            $row = $db->query(
                "SELECT is_nullable FROM information_schema.columns
                 WHERE table_schema='public' AND table_name = ? AND column_name='subcon_id'",
                [$table],
            )->getFirstRow('array');

            $this->assertSame('NO', $row['is_nullable'] ?? null, "{$table}.subcon_id seharusnya NOT NULL.");
        }
    }

    // ------------------------------------------------------------- §87

    /**
     * Stok di luar ledger dilaporkan, bukan disembunyikan.
     *
     * `reconcile()` hanya membandingkan `main_product_details`, sehingga
     * `materials.quantity` — satu-satunya saldo yang masih diubah langsung —
     * tidak pernah terperiksa. Yang paling perlu diawasi justru yang paling
     * luput.
     */
    public function testOffLedgerStockIsReported(): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $subconId = (int) $db->query("SELECT id FROM subcons LIMIT 1")->getFirstRow('array')['id'];
        $unitId   = (int) $db->query("SELECT id FROM units LIMIT 1")->getFirstRow('array')['id'];

        $db->table('materials')->insert([
            'code'       => 'ORTEST-LUAR',
            'name'       => 'Material di luar ledger',
            'subcon_id'  => $subconId,
            'unit_id'    => $unitId,
            'quantity'   => 123,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $reported = ServiceFactory::inventoryService()->offLedgerStock();
        $codes    = array_column($reported, 'code');

        $this->assertContains('ORTEST-LUAR', $codes, 'Stok di luar ledger tidak dilaporkan (§87).');
    }

    /** Saldo nol tidak perlu dilaporkan — ia tidak menyembunyikan apa pun. */
    public function testMaterialsWithoutStockAreNotReported(): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $subconId = (int) $db->query("SELECT id FROM subcons LIMIT 1")->getFirstRow('array')['id'];
        $unitId   = (int) $db->query("SELECT id FROM units LIMIT 1")->getFirstRow('array')['id'];

        $db->table('materials')->insert([
            'code'       => 'ORTEST-KOSONG',
            'name'       => 'Material tanpa saldo',
            'subcon_id'  => $subconId,
            'unit_id'    => $unitId,
            'quantity'   => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $codes = array_column(ServiceFactory::inventoryService()->offLedgerStock(), 'code');

        $this->assertNotContains('ORTEST-KOSONG', $codes);
    }
}
