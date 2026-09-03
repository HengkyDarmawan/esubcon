<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\CancelFlag;
use App\Enums\TransactionFlag;
use App\Enums\TransactionStatus;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Schedule — permintaan kerja PT IRC kepada subcon (AUDIT_AND_REFACTOR.md §19, §70).
 *
 * Schedule adalah akar dari hampir semua dokumen lain: permintaan material, PO,
 * surat jalan, produksi, QC, dan pengiriman FG semuanya menunjuk balik ke sini.
 * Karena itu seeder ini jalan lebih dulu dari seluruh seeder transaksi lain.
 *
 * ---------------------------------------------------------------------------
 * STATUS SCHEDULE TIDAK DISIMPAN
 *
 * `ScheduleLifecycleService::statusOf()` MENURUNKAN label dari keadaan sekitar,
 * bukan membacanya dari satu kolom (§19, §70):
 *
 *   VOID        <- `status_cancel = 1`
 *   DRAFT       <- `status_sj = 0`
 *   COMPLETED   <- seluruh baris FG sudah diterima-baik oleh IRC
 *   IN_PROGRESS <- produksi tercatat, atau FG sudah diterima sebagian
 *   REVISED     <- ada potret versi lama, dan pekerjaannya belum bergerak
 *   RELEASED    <- selebihnya
 *
 * Akibatnya seeder ini TIDAK bisa menuliskan "COMPLETED" atau "IN_PROGRESS"
 * begitu saja. Yang bisa dibuatnya langsung hanya DRAFT, RELEASED, REVISED, dan
 * VOID; dua status sisanya lahir sendiri setelah `DemoCheckupsSeeder` dan
 * `DemoFgReceiptsSeeder` mengerjakan bagiannya. Justru itulah yang ingin diuji:
 * kalau label bisa dipalsukan dari seeder, ia bukan label yang diturunkan.
 * ---------------------------------------------------------------------------
 *
 * `transactions.code` diberi awalan `DEMO-` supaya `php spark demo:reset` dapat
 * mengenali miliknya sendiri tanpa menyentuh data lain di database yang sama.
 */
final class DemoTransactionsSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * Naskah schedule.
     *
     * [nomor, subcon, status_sj, dibatalkan?, flag material?, direvisi?, hari,
     *  [kode FG => qty, ...]]
     */
    private const SCHEDULES = [
        // --- WKI -------------------------------------------------------------
        ['DEMO-SCH-WKI-01', DemoScenario::WKI, TransactionStatus::DRAFT, false, false, false, 5,
            ['FG-KAOS-01' => 500]],

        ['DEMO-SCH-WKI-02', DemoScenario::WKI, TransactionStatus::CONFIRMED_SUBCON, false, false, false, 10,
            ['FG-KEMEJA-01' => 300, 'FG-CELANA-01' => 200]],

        ['DEMO-SCH-WKI-03', DemoScenario::WKI, TransactionStatus::APPROVED_IRC, false, false, true, 15,
            ['FG-KAOS-01' => 800]],

        // Inilah schedule yang dipakai seluruh alur produksi di seeder berikutnya.
        ['DEMO-SCH-WKI-04', DemoScenario::WKI, TransactionStatus::APPROVED_IRC, false, false, false, 20,
            ['FG-KAOS-01' => 1000, 'FG-KEMEJA-01' => 400]],

        ['DEMO-SCH-WKI-05', DemoScenario::WKI, TransactionStatus::APPROVED_IRC, false, false, false, 30,
            ['FG-CELANA-01' => 250]],

        ['DEMO-SCH-WKI-06', DemoScenario::WKI, TransactionStatus::CONFIRMED_SUBCON, true, false, false, 35,
            ['FG-KAOS-01' => 150]],

        // --- NEXA ------------------------------------------------------------
        ['DEMO-SCH-NEXA-01', DemoScenario::NEXA, TransactionStatus::DRAFT, false, false, false, 8,
            ['FG-KEMEJA-01' => 220]],

        ['DEMO-SCH-NEXA-02', DemoScenario::NEXA, TransactionStatus::CONFIRMED_SUBCON, false, false, false, 12,
            ['FG-CELANA-01' => 180]],

        ['DEMO-SCH-NEXA-03', DemoScenario::NEXA, TransactionStatus::APPROVED_IRC, false, false, false, 25,
            ['FG-KAOS-01' => 600]],

        ['DEMO-SCH-NEXA-04', DemoScenario::NEXA, TransactionStatus::APPROVED_IRC, false, false, false, 40,
            ['FG-KEMEJA-01' => 150]],

        // Schedule berjenis material (§26): yang dikirim IRC adalah bahan, bukan
        // permintaan barang jadi. `transaction_material = 1` yang membedakannya.
        ['DEMO-SCH-NEXA-05', DemoScenario::NEXA, TransactionStatus::CONFIRMED_SUBCON, false, true, false, 45,
            ['FG-CELANA-01' => 100]],
    ];

    /**
     * Schedule yang akan dipakai seeder lain sebagai jalur utama. Dinamai di sini
     * supaya perubahan naskah cukup dilakukan di satu berkas.
     */
    public const MAIN_FLOW_WKI  = 'DEMO-SCH-WKI-04';
    public const MAIN_FLOW_NEXA = 'DEMO-SCH-NEXA-03';

    /** Schedule yang harus berakhir COMPLETED — dipenuhi penuh oleh FG receipt. */
    public const COMPLETED_WKI  = 'DEMO-SCH-WKI-05';
    public const COMPLETED_NEXA = 'DEMO-SCH-NEXA-04';

    public function run(): void
    {
        if (DemoScenario::alreadySeeded($this->db, 'transactions', 'code', DemoScenario::MARKER)) {
            return;
        }

        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'principal.irc']);
        $inventory = ServiceFactory::inventoryService();
        $ircId     = $this->idOf('subcons', ['code' => DemoScenario::IRC]);

        foreach (self::SCHEDULES as [$code, $subconCode, $status, $cancelled, $isMaterial, $revised, $day, $lines]) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);

            $this->db->table('transactions')->insert([
                'code'                 => $code,
                'name_sj'              => sprintf('Order Produksi %s', $subconCode),
                'subcon_id'            => $subconId,
                'main_subcon_id'       => $ircId,
                'vendor'               => $this->nameOf($subconCode),
                'date'                 => DemoScenario::day($day),
                'status_sj'            => $status->value,
                'status_cancel'        => $cancelled ? CancelFlag::CANCELLED->value : CancelFlag::ACTIVE->value,
                'transaction_material' => $isMaterial ? TransactionFlag::MATERIAL->value : TransactionFlag::PRODUCT->value,
                'created_by'           => $createdBy,
                'updated_by'           => $createdBy,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
            $transactionId = (int) $this->db->insertID();

            foreach ($lines as $fgCode => $qty) {
                $this->addLine($transactionId, $subconCode, $subconId, $fgCode, (int) $qty, $createdBy, $now, $inventory);
            }

            if ($revised) {
                $this->reviseFirstLine($transactionId, $createdBy);
            }
        }
    }

    /**
     * Satu baris schedule, lengkap dengan dua potret yang §16 dan §90 minta:
     * BOM yang berlaku saat itu, dan harga yang berlaku saat itu.
     */
    private function addLine(
        int $transactionId,
        string $subconCode,
        int $subconId,
        string $fgCode,
        int $qty,
        int $createdBy,
        string $now,
        \App\Services\InventoryService $inventory,
    ): void {
        $mainProductId = $this->idOf('main_products', ['code' => $fgCode]);
        $stockRowId    = $inventory->resolveDetailId($subconId, $mainProductId, $createdBy);
        $product       = $this->db->table('main_products')->select('name')->where('id', $mainProductId)->get()->getRowArray();

        $bomId   = $this->activeBomId($mainProductId, $subconId);
        $priceId = $this->activePricelistDetailId($mainProductId, $subconCode);
        $price   = (int) $this->db->table('main_pricelist_details')
            ->select('grand_total_price')
            ->where('id', $priceId)
            ->get()->getRowArray()['grand_total_price'];

        $this->db->table('transaction_details')->insert([
            'transaction_id' => $transactionId,
            'code'           => $fgCode,
            // §5, §141: baris schedule menunjuk ke baris stok FG milik SUBCON,
            // bukan ke katalog global. Tanpa itu `fulfillmentOf()` tidak dapat
            // mencocokkan pengiriman dengan permintaannya.
            'product_id'        => $stockRowId,
            'product_code'      => $fgCode,
            'product_name'      => $product['name'],
            'qty'               => $qty,
            'description'       => sprintf('Produksi %s', $product['name']),
            'detail'            => 'Baris dataset demo.',
            'detail_production' => 'Jahit + finishing',
            'total'             => $qty * $price,
            'balance'           => $qty,
            'qty_available'     => 0,
            'straight_cut'      => 0,
            // Potret: master boleh berubah, angka schedule ini tidak ikut geser.
            'fix_main_bom_id'              => $bomId,
            'fix_main_pricelist_detail_id' => $priceId,
            'created_by'                   => $createdBy,
            'updated_by'                   => $createdBy,
            'created_at'                   => $now,
            'updated_at'                   => $now,
        ]);
        $detailId = (int) $this->db->insertID();

        // §16, §80: komponen BOM dibekukan ke baris schedule pada saat dipakai.
        ServiceFactory::bomRevisionService()->snapshot($detailId, $bomId);
    }

    /**
     * Revisi schedule lewat service, bukan dengan menyisipkan baris
     * `transaction_revisions` sendiri: yang menentukan nomor revisi, menyalin
     * baris lama, dan menolak revisi atas pekerjaan yang sudah bergerak adalah
     * `ScheduleRevisionService`, dan menirunya berarti menebak.
     */
    private function reviseFirstLine(int $transactionId, int $actorId): void
    {
        $detail = $this->db->table('transaction_details')
            ->select('id, qty')
            ->where('transaction_id', $transactionId)
            ->orderBy('id')
            ->get()->getRowArray();

        ServiceFactory::scheduleRevisionService()->revise(
            $transactionId,
            [(int) $detail['id'] => (int) $detail['qty'] + 100],
            'Permintaan pelanggan bertambah 100 pcs setelah schedule dilepas.',
            $actorId,
        );
    }

    // ---------------------------------------------------------------- bantuan

    /** BOM aktif (`status = '1'`) untuk pasangan barang dan perusahaan ini. */
    private function activeBomId(int $mainProductId, int $subconId): int
    {
        $row = $this->db->table('main_boms')
            ->select('id')
            ->where(['main_product_id' => $mainProductId, 'subcon_id' => $subconId, 'status' => '1'])
            ->orderBy('revision', 'DESC')
            ->get()->getRowArray();

        if ($row === null) {
            throw new \RuntimeException(
                "DemoTransactionsSeeder: tidak ada BOM aktif untuk main_product #{$mainProductId} di subcon #{$subconId}. "
                . 'Jalankan DemoMainBomsSeeder lebih dulu.',
            );
        }

        return (int) $row['id'];
    }

    /** Baris harga pada daftar yang sedang berlaku. */
    private function activePricelistDetailId(int $mainProductId, string $subconCode): int
    {
        return $this->idOf('main_pricelist_details', [
            'main_pricelist_id' => $this->idOf('main_pricelists', ['number' => sprintf('MPL-%s-01', $subconCode)]),
            'main_product_id'   => $mainProductId,
        ]);
    }

    private function nameOf(string $subconCode): string
    {
        return (string) $this->db->table('subcons')
            ->select('name')
            ->where('code', $subconCode)
            ->get()->getRowArray()['name'];
    }
}
