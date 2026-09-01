<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Exceptions\BusinessRuleException;
use App\Services\BomRevisionService;
use App\Support\ServiceFactory;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * AUDIT_AND_REFACTOR.md §15, §16, §68, §90.
 *
 * §68 menyatakannya singkat: *"Perubahan master tidak boleh mengubah transaksi
 * historis secara retroaktif."*
 *
 * Sebagian sudah aman sebelum port ini: `fix_main_bom_id` menyematkan BOM mana
 * yang dipakai schedule. Yang tidak aman adalah ISI BOM itu — menyunting
 * `quantity` sebuah komponen akan mengubah kebutuhan material schedule yang
 * sudah berjalan, karena yang disematkan hanyalah id header sedangkan yang
 * menentukan hasil adalah angkanya.
 *
 * Test di berkas ini menjaga dua hal: BOM terpakai tidak dapat disunting, dan
 * snapshot tetap utuh sekalipun masternya berubah.
 *
 * Lihat catatan `$migrate` di DocumentCodeServiceTest soal penyiapan database.
 *
 * @internal
 */
final class BomRevisionServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    private BomRevisionService $boms;

    private int $subconId;
    private int $unitId;
    private int $fgProductId;
    private int $materialProductId;
    private int $bomId;
    private int $transactionId;
    private int $detailId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFixtures();
        $this->boms = ServiceFactory::bomRevisionService();
    }

    protected function tearDown(): void
    {
        $this->clearFixtures();
        parent::tearDown();
    }

    // ---------------------------------------------------- §16/§68: penjagaan

    public function testUnusedBomRemainsEditable(): void
    {
        $this->boms->assertEditable($this->bomId);

        $this->addToAssertionCount(1);
    }

    /**
     * Inti §68: begitu sebuah schedule memakainya, isi BOM tidak boleh berubah.
     */
    public function testBomUsedByAScheduleCannotBeEdited(): void
    {
        $this->useBomInSchedule();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessageMatches('/sudah dipakai oleh 1 baris schedule/');

        $this->boms->assertEditable($this->bomId);
    }

    public function testRefusalPointsToTheWayOut(): void
    {
        $this->useBomInSchedule();

        try {
            $this->boms->assertEditable($this->bomId);
            $this->fail('Seharusnya ditolak.');
        } catch (BusinessRuleException $e) {
            // §16 memberi jalan keluarnya; pesannya harus menyebutkannya,
            // supaya operator tidak menyimpulkan bahwa BOM tidak dapat diubah
            // selamanya.
            $this->assertStringContainsString('revisi baru', $e->getMessage());
        }
    }

    public function testUsageCountReflectsEveryScheduleLine(): void
    {
        $this->useBomInSchedule();
        $this->useBomInSchedule('BOMTEST-DET-2');

        $this->assertSame(2, $this->boms->usageCount($this->bomId));
    }

    // ------------------------------------------------------- §15/§16: revisi

    /**
     * §16: perubahan dilakukan lewat revisi baru — yang lama TIDAK diubah dan
     * TIDAK dihapus, karena schedule lama masih menunjuknya.
     */
    public function testRevisionCreatesANewBomWithoutTouchingTheOldOne(): void
    {
        $this->useBomInSchedule();

        $newBomId = $this->boms->createRevision($this->bomId);

        $this->assertNotSame($this->bomId, $newBomId);

        $old = $this->bomRow($this->bomId);
        $new = $this->bomRow($newBomId);

        $this->assertSame(1, (int) $old['revision']);
        $this->assertSame(2, (int) $new['revision'], '§15: revisi berikutnya.');
        $this->assertSame('0', (string) $old['status'], 'Yang lama dinonaktifkan, bukan dihapus.');
        $this->assertSame('1', (string) $new['status']);
    }

    public function testRevisionCopiesTheComponentsSoChangesReadAsADifference(): void
    {
        $newBomId = $this->boms->createRevision($this->bomId);

        $count = db_connect()->table('main_bom_details')
            ->where('main_bom_id', $newBomId)
            ->countAllResults();

        $this->assertSame(1, $count, 'Revisi bermula sebagai duplikat, lalu disunting.');
    }

    /** Revisi baru boleh disunting — itulah gunanya. */
    public function testNewRevisionIsEditable(): void
    {
        $this->useBomInSchedule();

        $newBomId = $this->boms->createRevision($this->bomId);

        $this->boms->assertEditable($newBomId);

        $this->addToAssertionCount(1);
    }

    // ------------------------------------------------------ §16/§90: snapshot

    public function testSnapshotCapturesTheQuantitiesAtTheTimeOfUse(): void
    {
        $this->useBomInSchedule();
        $this->boms->snapshot($this->detailId, $this->bomId);

        $snapshot = $this->boms->snapshotOf($this->detailId);

        $this->assertCount(1, $snapshot);
        $this->assertSame(0, bccomp('5', $snapshot[0]['quantity'], 6));
        $this->assertSame('BOMTEST-MAT', $snapshot[0]['material_code'], '§90: kodenya ikut disnapshot.');
        $this->assertSame(1, $snapshot[0]['bom_revision']);
    }

    /**
     * Inti §16: perhitungan lama tetap dapat direproduksi sekalipun master
     * berubah. Snapshot dibaca tanpa menyentuh master sama sekali.
     */
    public function testSnapshotSurvivesMasterBomChange(): void
    {
        $this->useBomInSchedule();
        $this->boms->snapshot($this->detailId, $this->bomId);

        // Master diubah langsung, meniru jalur yang belum terjaga.
        db_connect()->table('main_bom_details')
            ->where('main_bom_id', $this->bomId)
            ->update(['quantity' => 99]);

        $snapshot = $this->boms->snapshotOf($this->detailId);

        $this->assertSame(0, bccomp('5', $snapshot[0]['quantity'], 6), 'Snapshot tidak boleh ikut berubah.');
    }

    /** Snapshot yang sudah ada tidak ditimpa — yang pertama itulah yang dipakai. */
    public function testSnapshotIsIdempotent(): void
    {
        $this->useBomInSchedule();
        $this->boms->snapshot($this->detailId, $this->bomId);

        db_connect()->table('main_bom_details')->where('main_bom_id', $this->bomId)->update(['quantity' => 99]);

        $this->boms->snapshot($this->detailId, $this->bomId);

        $snapshot = $this->boms->snapshotOf($this->detailId);
        $this->assertCount(1, $snapshot);
        $this->assertSame(0, bccomp('5', $snapshot[0]['quantity'], 6));
    }

    // --------------------------------------------------------- §68: drift

    /**
     * Selama penjagaan belum terpasang di SELURUH jalur penyuntingan,
     * pemeriksaan ini yang membuat penyimpangan terlihat alih-alih diam.
     */
    public function testDriftIsDetectedWhenMasterDivergesFromSnapshot(): void
    {
        $this->useBomInSchedule();
        $this->boms->snapshot($this->detailId, $this->bomId);

        $this->assertSame([], $this->boms->driftFor($this->detailId), 'Belum ada perbedaan.');

        db_connect()->table('main_bom_details')->where('main_bom_id', $this->bomId)->update(['quantity' => 7]);

        $drift = $this->boms->driftFor($this->detailId);

        $this->assertCount(1, $drift);
        $this->assertSame(0, bccomp('5', $drift[0]['snapshot_qty'], 6));
        $this->assertSame(0, bccomp('7', $drift[0]['master_qty'], 6));
    }

    /** Komponen yang hilang dari master juga penyimpangan: schedule lama tetap membutuhkannya. */
    public function testMissingComponentCountsAsDrift(): void
    {
        $this->useBomInSchedule();
        $this->boms->snapshot($this->detailId, $this->bomId);

        db_connect()->table('main_bom_details')->where('main_bom_id', $this->bomId)->delete();

        $drift = $this->boms->driftFor($this->detailId);

        $this->assertCount(1, $drift);
        $this->assertNull($drift[0]['master_qty']);
    }

    // ------------------------------------------------------------- bantuan

    private function useBomInSchedule(string $code = 'BOMTEST-DET'): void
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('transaction_details')->insert([
            'transaction_id'  => $this->transactionId,
            'product_id'      => $this->fgProductId,
            'fix_main_bom_id' => $this->bomId,
            'code'            => $code,
            'qty'             => 100,
            'description'     => 'BOMTEST',
            'total'           => 0,
            'balance'         => 0,
            'created_by'      => 1,
            'updated_by'      => 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        // Baris pertama yang dipakai sebagai acuan snapshot.
        if ($code === 'BOMTEST-DET') {
            $this->detailId = (int) $db->insertID();
        }
    }

    /** @return array<string, mixed> */
    private function bomRow(int $id): array
    {
        return db_connect()->table('main_boms')->where('id', $id)->get()->getFirstRow('array');
    }

    private function seedFixtures(): void
    {
        $this->clearFixtures();

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('units')->insert(['name' => 'BOMTEST-GRAM', 'created_at' => $now, 'updated_at' => $now]);
        $this->unitId = (int) $db->insertID();

        $db->table('subcons')->insert([
            'code' => 'BOMTEST-SC', 'name' => 'BOMTEST Subcon', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subconId = (int) $db->insertID();

        foreach ([['BOMTEST-FG', 'FG'], ['BOMTEST-MAT', 'Material']] as [$code, $category]) {
            $db->table('main_products')->insert([
                'code' => $code, 'name' => $code, 'category' => $category,
                'unit_id' => $this->unitId, 'quantity' => 0, 'status' => '1',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $productIds[] = (int) $db->insertID();
        }
        [$this->fgProductId, $this->materialProductId] = $productIds;

        $db->table('main_boms')->insert([
            'main_product_id' => $this->fgProductId,
            'subcon_id'       => $this->subconId,
            'code'            => 'BOMTEST-BOM',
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
            'name'            => 'BOMTEST komponen',
            'quantity'        => 5,
            'unit_id'         => $this->unitId,
            'price'           => '0',
            'status'          => '1',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $db->table('transactions')->insert([
            'code' => 'BOMTEST-TX', 'name_sj' => 'BOMTEST', 'subcon_id' => $this->subconId,
            'date' => date('Y-m-d'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->transactionId = (int) $db->insertID();
    }

    private function clearFixtures(): void
    {
        $db = db_connect();

        $db->query("DELETE FROM audit_logs WHERE entity_type = 'main_bom'");
        $db->query("DELETE FROM transaction_detail_bom_snapshots WHERE transaction_detail_id IN (SELECT td.id FROM transaction_details td JOIN transactions t ON t.id = td.transaction_id WHERE t.code LIKE 'BOMTEST-%')");
        $db->query("DELETE FROM transaction_details WHERE transaction_id IN (SELECT id FROM transactions WHERE code LIKE 'BOMTEST-%')");
        $db->query("DELETE FROM transactions WHERE code LIKE 'BOMTEST-%'");
        $db->query("DELETE FROM main_bom_details WHERE main_bom_id IN (SELECT id FROM main_boms WHERE code LIKE 'BOMTEST-%')");
        $db->query("DELETE FROM main_boms WHERE code LIKE 'BOMTEST-%'");
        $db->query("DELETE FROM main_products WHERE code LIKE 'BOMTEST-%'");
        $db->query("DELETE FROM subcons WHERE code LIKE 'BOMTEST-%'");
        $db->query("DELETE FROM units WHERE name LIKE 'BOMTEST-%'");
    }
}
