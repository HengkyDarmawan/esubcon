<?php

declare(strict_types=1);

namespace Tests\Database;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §86 — port 39.
 *
 * Tabel yang lahir sejak port 6 terindeks sesuai pola querynya. Seluruh tabel
 * warisan `InitialSchema` tidak punya satu pun indeks sekunder — sehingga
 * setiap penyaringan berdasar pemilik atau induk adalah pemindaian tabel penuh.
 *
 * Dua di antaranya berada di jalur terpanas yang ada: `subcon_users.user_id`
 * dibaca pada setiap permintaan, dan `main_product_details (subcon_id,
 * main_product_id)` pada setiap posting ledger.
 *
 * Yang diperiksa di sini bukan rencana indeksnya, melainkan **keadaan database
 * yang sebenarnya** — sebuah migration yang tidak jadi dijalankan akan lolos
 * dari pemeriksaan terhadap daftar, tetapi tidak dari pemeriksaan ini.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class IndexCoverageTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    /**
     * Kolom yang WAJIB terindeks, beserta pemanggil yang membuatnya panas.
     *
     * Daftarnya sengaja pendek: §86 melarang menambah indeks membabi buta, jadi
     * yang masuk sini hanya yang punya pemanggil nyata dan sering.
     *
     * @var list<array{table: string, column: string, why: string}>
     */
    private const REQUIRED = [
        ['table' => 'subcon_users', 'column' => 'user_id',
         'why' => 'CompanyScopeService::resolve() — setiap permintaan'],
        ['table' => 'main_product_details', 'column' => 'subcon_id',
         'why' => 'InventoryService::resolveDetailId() — setiap posting ledger'],
        ['table' => 'main_product_details', 'column' => 'main_product_id',
         'why' => 'pembacaan saldo per produk'],
        ['table' => 'transactions', 'column' => 'subcon_id',
         'why' => 'penyaringan kepemilikan pada daftar schedule (§5)'],
        ['table' => 'transaction_details', 'column' => 'transaction_id',
         'why' => 'setiap pembacaan schedule beserta barisnya'],
        ['table' => 'checkups', 'column' => 'transaction_id',
         'why' => 'ScheduleLifecycleService::hasStarted(), downstreamOf()'],
        ['table' => 'delivery_materials', 'column' => 'transaction_id',
         'why' => 'daftar surat jalan per schedule'],
        ['table' => 'delivery_material_details', 'column' => 'delivery_material_id',
         'why' => 'pembacaan baris surat jalan'],
        ['table' => 'delivery_material_details', 'column' => 'transaction_id',
         'why' => 'getRemainingDeliveryQty()'],
        ['table' => 'delivery_products', 'column' => 'transaction_id',
         'why' => 'daftar surat jalan FG per schedule'],
        ['table' => 'delivery_product_details', 'column' => 'delivery_product_id',
         'why' => 'pembacaan baris surat jalan FG'],
        ['table' => 'delivery_product_details', 'column' => 'transaction_id',
         'why' => 'FgReceiptService::fulfillmentOf()'],
        ['table' => 'material_orders', 'column' => 'purchase_order_id',
         'why' => 'getOrdersByPO()'],
        ['table' => 'material_order_details', 'column' => 'material_id',
         'why' => 'MaterialReceiptService::outstandingByOrderLine()'],
        ['table' => 'material_transactions', 'column' => 'transaction_id',
         'why' => 'subquery harga, penghapusan schedule'],
        ['table' => 'product_transactions', 'column' => 'transaction_id',
         'why' => 'idem'],
        ['table' => 'materials', 'column' => 'subcon_id',
         'why' => 'daftar material per subcon'],
        ['table' => 'products', 'column' => 'subcon_id',
         'why' => 'daftar produk per subcon'],
    ];

    public function testEveryHotColumnIsIndexed(): void
    {
        $db      = db_connect();
        $missing = [];

        foreach (self::REQUIRED as $req) {
            if (! $db->tableExists($req['table'])) {
                continue;
            }

            // Indeks apa pun yang DIAWALI kolom ini sudah melayaninya —
            // termasuk indeks komposit dan unique constraint. Yang dicari
            // adalah `(kolom` tepat setelah kurung buka.
            $rows = $db->query(
                "SELECT indexname FROM pg_indexes
                 WHERE schemaname = 'public' AND tablename = ? AND indexdef LIKE ?",
                [$req['table'], '%(' . $req['column'] . '%'],
            )->getResultArray();

            if ($rows === []) {
                $missing[] = sprintf('%s.%s — %s', $req['table'], $req['column'], $req['why']);
            }
        }

        $this->assertSame(
            [],
            $missing,
            "Kolom panas tanpa indeks (§86):\n" . implode("\n", $missing),
        );
    }

    /**
     * Daftar di atas dan daftar di migration menyebut hal yang sama.
     *
     * Keduanya sengaja terpisah — yang satu menyatakan niat, yang lain
     * keadaan — tetapi keduanya tidak boleh berbeda diam-diam.
     */
    public function testTheRequiredListMatchesTheMigration(): void
    {
        $migration = (string) file_get_contents(
            APPPATH . 'Database/Migrations/2026-08-30-830000_AddOperationalIndexes.php',
        );

        foreach (self::REQUIRED as $req) {
            // Kolom yang sudah terlayani unique index dari port lain tidak
            // wajib disebut di migration ini.
            if ($req['table'] === 'material_order_details' && $req['column'] === 'material_id') {
                continue;
            }

            $this->assertStringContainsString(
                $req['table'],
                $migration,
                "Tabel {$req['table']} tidak disebut di migration indeks.",
            );
        }
    }
}
