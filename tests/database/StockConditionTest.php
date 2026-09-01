<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Enums\InventoryMovementType;
use App\Enums\StockCondition;
use App\Exceptions\BusinessRuleException;
use App\Services\InventoryService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §22, §57, §58, §111.
 *
 * Sebelum kondisi stok ada, barang yang ditolak IRC tidak punya tempat di mana
 * pun: ia tercatat sebagai baris `fg_rejections` — sebuah FAKTA — tetapi tanpa
 * SALDO. Secara fisik ia ada di gudang; menurut ledger ia tidak ada.
 *
 * Yang dikunci di berkas ini bukan "kolomnya bertambah", melainkan tiga hal
 * yang menentukan apakah stok masih dapat dipertanggungjawabkan:
 *
 *   - saldo tiap kondisi berdiri sendiri dan tidak saling mencemari;
 *   - rekonsiliasi memeriksa PER KONDISI, sehingga total yang kebetulan cocok
 *     tidak dapat menyembunyikan barang karantina yang tercatat sebagai baik;
 *   - perpindahan kondisi tidak menciptakan maupun menghilangkan barang.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class StockConditionTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private InventoryService $inventory;

    private int $subconId;
    private int $productId;
    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->inventory = ServiceFactory::inventoryService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------- kolom lama tidak berubah arti

    /**
     * Inti dari keputusan "kolom, bukan baris": `quantity` tetap berarti BAIK.
     *
     * Ada tujuh query — termasuk perhitungan kebutuhan BOM — yang membaca
     * `main_product_details` lewat (produk, subcon). Kalau `quantity` mulai
     * mencakup barang rusak, ketujuhnya ikut salah tanpa satu pun berubah.
     */
    public function testGoodConditionStillWritesToTheOriginalQuantityColumn(): void
    {
        $this->post('1000', StockCondition::GOOD);

        $row = $this->stockRow();

        $this->assertSame(0, bccomp('1000', (string) $row['quantity'], 6));
        $this->assertSame(0, bccomp('0', (string) $row['quantity_quarantine'], 6));
    }

    public function testQuarantineDoesNotTouchTheGoodBalance(): void
    {
        $this->post('1000', StockCondition::GOOD);
        $this->post('30', StockCondition::QUARANTINE);

        $row = $this->stockRow();

        $this->assertSame(0, bccomp('1000', (string) $row['quantity'], 6), 'Karantina tidak boleh menambah stok yang siap pakai.');
        $this->assertSame(0, bccomp('30', (string) $row['quantity_quarantine'], 6));
    }

    /**
     * §22: hanya barang baik yang boleh tampak tersedia. Kalau barang rusak ikut
     * terhitung, kekurangannya baru ketahuan saat produksi sudah berjalan.
     */
    public function testOnlyGoodCountsAsAvailable(): void
    {
        $this->assertTrue(StockCondition::GOOD->countsAsAvailable());

        foreach ([StockCondition::QUARANTINE, StockCondition::DAMAGED, StockCondition::REWORK] as $condition) {
            $this->assertFalse(
                $condition->countsAsAvailable(),
                sprintf('%s tidak boleh terhitung sebagai stok siap pakai.', $condition->label()),
            );
        }
    }

    // ------------------------------------------------------- saldo per kondisi

    public function testBalancesReadEveryConditionSeparately(): void
    {
        $this->post('1000', StockCondition::GOOD);
        $this->post('30', StockCondition::QUARANTINE);
        $this->post('5', StockCondition::DAMAGED);

        $balances = $this->inventory->balances($this->subconId, $this->productId);

        $this->assertSame(0, bccomp('1000', $balances[StockCondition::GOOD->value], 6));
        $this->assertSame(0, bccomp('30', $balances[StockCondition::QUARANTINE->value], 6));
        $this->assertSame(0, bccomp('5', $balances[StockCondition::DAMAGED->value], 6));
        $this->assertSame(0, bccomp('0', $balances[StockCondition::REWORK->value], 6));
    }

    public function testLedgerBalanceIsScopedToOneCondition(): void
    {
        $this->post('1000', StockCondition::GOOD);
        $this->post('30', StockCondition::QUARANTINE);

        $this->assertSame(
            0,
            bccomp('30', $this->inventory->ledgerBalance($this->subconId, $this->productId, StockCondition::QUARANTINE), 6),
            'Ledger karantina ikut menghitung mutasi barang baik.',
        );
    }

    /**
     * Kekurangan ditolak per kondisi, bukan atas totalnya: 1000 barang baik
     * tidak membuat 30 barang karantina boleh dikeluarkan 50.
     */
    public function testShortageIsRejectedPerConditionNotAgainstTheTotal(): void
    {
        $this->post('1000', StockCondition::GOOD);
        $this->post('30', StockCondition::QUARANTINE);

        $this->expectException(BusinessRuleException::class);

        $this->post('-50', StockCondition::QUARANTINE);
    }

    // ---------------------------------------------------- §87: rekonsiliasinya

    public function testReconcileIsCleanAcrossConditions(): void
    {
        $this->post('1000', StockCondition::GOOD);
        $this->post('30', StockCondition::QUARANTINE);

        $this->assertSame([], $this->mine($this->inventory->reconcile()));
    }

    /**
     * Test terpenting di berkas ini.
     *
     * Barang dipindahkan dari karantina ke baik langsung di tabel saldo —
     * TOTALNYA tetap sama persis, sehingga pemeriksaan atas total tidak akan
     * melihat apa pun. Yang sedang dijaga justru pemisahannya.
     */
    public function testReconcileDetectsAConditionSwapThatLeavesTheTotalUnchanged(): void
    {
        $this->post('1000', StockCondition::GOOD);
        $this->post('30', StockCondition::QUARANTINE);

        $detailId = $this->inventory->resolveDetailId($this->subconId, $this->productId);
        db_connect()->table('main_product_details')->where('id', $detailId)->update([
            'quantity'            => 1030,
            'quantity_quarantine' => 0,
        ]);

        $differences = $this->mine($this->inventory->reconcile());

        $this->assertCount(2, $differences, 'Barang karantina yang berpindah menjadi baik tidak terdeteksi.');

        $byCondition = array_column($differences, 'difference', 'condition');
        $this->assertSame(0, bccomp('30', $byCondition[StockCondition::GOOD->value], 6));
        $this->assertSame(0, bccomp('-30', $byCondition[StockCondition::QUARANTINE->value], 6));
    }

    // ------------------------------------------------ §58: perpindahan kondisi

    public function testTransferMovesStockBetweenConditionsWithoutChangingTheTotal(): void
    {
        $this->post('30', StockCondition::QUARANTINE);

        $this->inventory->transfer(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            from: StockCondition::QUARANTINE,
            to: StockCondition::DAMAGED,
            baseQty: '12',
        );

        $balances = $this->inventory->balances($this->subconId, $this->productId);

        $this->assertSame(0, bccomp('18', $balances[StockCondition::QUARANTINE->value], 6));
        $this->assertSame(0, bccomp('12', $balances[StockCondition::DAMAGED->value], 6));
        $this->assertSame(
            0,
            bccomp('30', bcadd($balances[StockCondition::QUARANTINE->value], $balances[StockCondition::DAMAGED->value], 6), 6),
            'Perpindahan kondisi menciptakan atau menghilangkan barang.',
        );
        $this->assertSame([], $this->mine($this->inventory->reconcile()));
    }

    public function testTransferRecordsBothSidesInTheLedger(): void
    {
        $this->post('30', StockCondition::QUARANTINE);

        $ids = $this->inventory->transfer(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            from: StockCondition::QUARANTINE,
            to: StockCondition::REWORK,
            baseQty: '10',
            note: 'Dikirim ke perbaikan',
        );

        $rows = db_connect()->table('inventory_movements')
            ->whereIn('id', [$ids['out'], $ids['in']])
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $this->assertCount(2, $rows);
        $this->assertSame(StockCondition::QUARANTINE->value, $rows[0]['stock_condition']);
        $this->assertSame(0, bccomp('-10', (string) $rows[0]['base_qty'], 6));
        $this->assertSame(StockCondition::REWORK->value, $rows[1]['stock_condition']);
        $this->assertSame(0, bccomp('10', (string) $rows[1]['base_qty'], 6));
        $this->assertSame('Dikirim ke perbaikan', $rows[0]['note']);
    }

    /**
     * Barang yang tidak ada di karantina tidak dapat dipindahkan dari sana —
     * dan kegagalannya tidak boleh menyisakan separuh perpindahan.
     */
    public function testTransferBeyondTheSourceConditionIsRejectedAndLeavesNothingBehind(): void
    {
        $this->post('5', StockCondition::QUARANTINE);

        try {
            $this->inventory->transfer(
                subconId: $this->subconId,
                mainProductId: $this->productId,
                from: StockCondition::QUARANTINE,
                to: StockCondition::DAMAGED,
                baseQty: '9',
            );
            $this->fail('Perpindahan melebihi saldo kondisi asal seharusnya ditolak.');
        } catch (BusinessRuleException) {
            // diharapkan
        }

        $balances = $this->inventory->balances($this->subconId, $this->productId);
        $this->assertSame(0, bccomp('5', $balances[StockCondition::QUARANTINE->value], 6));
        $this->assertSame(0, bccomp('0', $balances[StockCondition::DAMAGED->value], 6));
        $this->assertSame([], $this->mine($this->inventory->reconcile()));
    }

    public function testTransferToTheSameConditionIsRejected(): void
    {
        $this->post('5', StockCondition::QUARANTINE);

        $this->expectException(BusinessRuleException::class);

        $this->inventory->transfer(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            from: StockCondition::QUARANTINE,
            to: StockCondition::QUARANTINE,
            baseQty: '1',
        );
    }

    public function testTransferOfANonPositiveQuantityIsRejected(): void
    {
        $this->post('5', StockCondition::QUARANTINE);

        $this->expectException(BusinessRuleException::class);

        $this->inventory->transfer(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            from: StockCondition::QUARANTINE,
            to: StockCondition::DAMAGED,
            baseQty: '-1',
        );
    }

    // ------------------------------------------------------------- bantuan

    private function post(string $qty, StockCondition $condition): int
    {
        $type = bccomp($qty, '0', 6) >= 0
            ? InventoryMovementType::MATERIAL_RECEIPT
            : InventoryMovementType::PRODUCTION_ISSUE;

        return $this->inventory->post(
            subconId: $this->subconId,
            mainProductId: $this->productId,
            type: $type,
            baseQty: $qty,
            condition: $condition,
        );
    }

    private function stockRow(): array
    {
        return db_connect()->table('main_product_details')
            ->where('subcon_id', $this->subconId)
            ->where('main_product_id', $this->productId)
            ->get()->getFirstRow('array');
    }

    /**
     * Rekonsiliasi memeriksa SELURUH database; database test dipakai bersama
     * test lain, jadi hanya baris milik fixture ini yang boleh dinilai.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private function mine(array $rows): array
    {
        return array_values(array_filter(
            $rows,
            fn (array $row): bool => (int) $row['main_product_id'] === $this->productId,
        ));
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'SCTEST-PCS', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'SCTEST-SC', 'name' => 'SCTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        $db->table('main_products')->insert([
            'code'       => 'SCTEST-FG',
            'name'       => 'Stock Condition Test FG',
            'category'   => 'Product',
            'unit_id'    => $this->unitId,
            'quantity'   => 0,
            'status'     => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->productId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM inventory_movements WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'SCTEST-%')");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'SCTEST-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'SCTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'SCTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'SCTEST-%'");
    }
}
