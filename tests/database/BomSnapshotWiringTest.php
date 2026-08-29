<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §16, §68, §90 — sisi penyambungan.
 *
 * Port 18 membangun snapshot-nya dan membuktikan bahwa `snapshotOf()` kebal
 * terhadap perubahan master. Tetapi selama perhitungan kebutuhan masih membaca
 * master, kekebalan itu tidak berarti apa-apa bagi pengguna — angka yang
 * dipakai sistem tetap ikut berubah.
 *
 * Test di berkas ini menguji SAMBUNGANNYA: query kebutuhan material
 * (`Transactions::getWithDetails()`) harus mengembalikan angka snapshot, bukan
 * angka master.
 *
 * Itulah bentuk §68 yang sesungguhnya: *"Perubahan master tidak boleh mengubah
 * transaksi historis secara retroaktif."*
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class BomSnapshotWiringTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private int $subconId;
    private int $unitId;
    private int $fgProductId;
    private int $materialProductId;
    private int $fgStockId;
    private int $bomId;
    private int $transactionId;
    private int $detailId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFixtures();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ------------------------------------------------ §68: master tidak menular

    /**
     * Inti port ini: setelah snapshot dibekukan, mengubah master TIDAK boleh
     * mengubah kebutuhan yang dihitung untuk schedule yang sudah ada.
     */
    public function testRequirementUsesSnapshotNotMasterAfterMasterChanges(): void
    {
        ServiceFactory::bomRevisionService()->snapshot($this->detailId, $this->bomId);

        $this->assertSame(0, bccomp('5', $this->requirementPerFg(), 6), 'Sebelum master diubah.');

        db_connect()->table('main_bom_details')
            ->where('main_bom_id', $this->bomId)
            ->update(['quantity' => 99]);

        $this->assertSame(
            0,
            bccomp('5', $this->requirementPerFg(), 6),
            '§68: perubahan master tidak boleh mengubah kebutuhan schedule yang sudah ada.',
        );
    }

    /**
     * §146: baris yang belum bersnapshot tetap memakai master — sehingga
     * schedule lama yang belum sempat di-backfill tidak kehilangan angkanya.
     */
    public function testRequirementFallsBackToMasterWithoutASnapshot(): void
    {
        $this->assertSame(0, bccomp('5', $this->requirementPerFg(), 6));

        db_connect()->table('main_bom_details')
            ->where('main_bom_id', $this->bomId)
            ->update(['quantity' => 8]);

        $this->assertSame(
            0,
            bccomp('8', $this->requirementPerFg(), 6),
            'Tanpa snapshot, master yang dipakai — bukan nol.',
        );
    }

    /** Snapshot milik schedule LAIN tidak boleh bocor ke schedule ini. */
    public function testSnapshotOfAnotherScheduleDoesNotLeak(): void
    {
        $otherDetailId = $this->addScheduleDetail('BOMWIRE-DET-2');

        // Hanya schedule lain yang bersnapshot, dengan angka yang berbeda.
        db_connect()->table('main_bom_details')->where('main_bom_id', $this->bomId)->update(['quantity' => 3]);
        ServiceFactory::bomRevisionService()->snapshot($otherDetailId, $this->bomId);
        db_connect()->table('main_bom_details')->where('main_bom_id', $this->bomId)->update(['quantity' => 7]);

        // Schedule ini belum bersnapshot, jadi memakai master (7) — bukan 3.
        $this->assertSame(0, bccomp('7', $this->requirementPerFg(), 6));
    }

    // ------------------------------------------------------------- bantuan

    /**
     * Kebutuhan material per satu FG, sebagaimana dibaca alur perhitungan.
     *
     * Sengaja lewat `getWithDetails()` — bukan lewat service — karena yang
     * sedang diuji adalah SAMBUNGANNYA ke query yang benar-benar dipakai.
     */
    private function requirementPerFg(): string
    {
        $data = ServiceFactory::transactionRepository()->findWithDetailsOrFail($this->transactionId);

        foreach ($data['details'] as $detail) {
            foreach (($detail['boms'] ?? []) as $bom) {
                if ((int) ($bom['material_id'] ?? 0) === $this->materialStockId) {
                    return (string) $bom['material_quantity'];
                }
            }
        }

        $this->fail('Baris BOM tidak ditemukan pada hasil perhitungan.');
    }

    private int $materialStockId;

    private function addScheduleDetail(string $code): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('transaction_details')->insert([
            'transaction_id'  => $this->transactionId,
            'product_id'      => $this->fgStockId,
            'fix_main_bom_id' => $this->bomId,
            'code'            => $code,
            'qty'             => 10,
            'description'     => 'BOMWIRE',
            'total'           => 0,
            'balance'         => 0,
            'created_by'      => 1,
            'updated_by'      => 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        return (int) $db->insertID();
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'BOMWIRE-GRAM', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'BOMWIRE-SC', 'name' => 'BOMWIRE Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        foreach ([['BOMWIRE-FG', 'FG'], ['BOMWIRE-MAT', 'Material']] as [$code, $category]) {
            $db->table('main_products')->insert([
                'code' => $code, 'name' => $code, 'category' => $category,
                'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $productIds[] = (int) $db->insertID();

            $db->table('main_product_details')->insert([
                'main_product_id' => end($productIds), 'subcon_id' => $this->subconId, 'quantity' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stockIds[] = (int) $db->insertID();
        }
        [$this->fgProductId, $this->materialProductId] = $productIds;
        [$this->fgStockId, $this->materialStockId]     = $stockIds;

        $db->table('main_boms')->insert([
            'main_product_id' => $this->fgProductId,
            'subcon_id'       => $this->subconId,
            'code'            => 'BOMWIRE-BOM',
            'revision'        => 1,
            'date'            => date('Y-m-d'),
            'price'           => 0,
            'status'          => '1',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $this->bomId = (int) $db->insertID();

        $db->table('main_bom_details')->insert([
            'main_bom_id'     => $this->bomId,
            'main_product_id' => $this->materialProductId,
            'name'            => 'BOMWIRE komponen',
            'quantity'        => 5,
            'unit_id'         => $this->unitId,
            'price'           => '0',
            'status'          => '1',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $db->table('transactions')->insert([
            'code' => 'BOMWIRE-TX', 'name_sj' => 'BOMWIRE', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();

        $this->detailId = $this->addScheduleDetail('BOMWIRE-DET');
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM transaction_detail_bom_snapshots WHERE transaction_detail_id IN (SELECT td.id FROM transaction_details td JOIN transactions t ON t.id = td.transaction_id WHERE t.code LIKE 'BOMWIRE-%')");
        $db->query("DELETE FROM transaction_details WHERE transaction_id IN (SELECT id FROM transactions WHERE code LIKE 'BOMWIRE-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'BOMWIRE-%'");
        $db->query("DELETE FROM main_bom_details WHERE main_bom_id IN (SELECT id FROM main_boms WHERE code LIKE 'BOMWIRE-%')");
        $db->query("DELETE FROM main_boms WHERE code LIKE 'BOMWIRE-%'");
        $db->query("DELETE FROM main_product_details WHERE main_product_id IN (SELECT id FROM main_products WHERE code LIKE 'BOMWIRE-%')");
        $db->query("DELETE FROM main_products WHERE code LIKE 'BOMWIRE-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'BOMWIRE-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'BOMWIRE-%'");
    }
}
