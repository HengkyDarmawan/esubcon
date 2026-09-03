<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Surat jalan barang jadi: subcon -> IRC (AUDIT_AND_REFACTOR.md §53, §56).
 *
 * Kebalikan arah dari `DemoDeliveryMaterialsSeeder`, dan kebalikan tanda
 * mutasinya: stok FG subcon BERKURANG sebesar yang dikirim
 * (`DeliveryProduct.php:285-289`). Yang menambah stok IRC bukan pengiriman ini,
 * melainkan penerimaan yang lolos pemeriksaan — dan itu urusan
 * `DemoFgReceiptsSeeder` berikutnya (§57).
 *
 * `delivery_products.status` DIBATASI CHECK `check_status` pada `'pending'` dan
 * `'confirm'` saja. `App\Enums\DeliveryStatus` yang mendaftarkan
 * `draft|confirm|cancel` karena itu tidak dapat dipakai di sini: dua dari tiga
 * nilainya akan ditolak database. Lihat catatan panjang di
 * `DemoDeliveryMaterialsSeeder`.
 *
 * Satu surat jalan sengaja dibiarkan `pending`: selama belum dikonfirmasi ia
 * tidak menggerakkan stok dan tidak dihitung sebagai pemenuhan schedule
 * (`fulfillmentOf()` menyaring `dp.status = 'confirm'`).
 */
final class DemoDeliveryProductsSeeder extends Seeder
{
    use DemoSeedTrait;

    private const PENDING = 'pending';
    private const CONFIRM = 'confirm';

    /**
     * Naskah pengiriman FG. [kode schedule, status, hari, kode FG, qty]
     *
     * Jumlahnya dijaga tidak melebihi hasil produksi lot yang bersangkutan —
     * `InventoryService` menolak saldo menjadi negatif, dan memang seharusnya:
     * mengirim barang yang belum jadi bukan kekeliruan pencatatan, melainkan
     * pernyataan yang tidak benar.
     */
    private const SHIPMENTS = [
        [DemoTransactionsSeeder::MAIN_FLOW_WKI,  self::CONFIRM, 70, 'FG-KAOS-01',   '300'],
        [DemoTransactionsSeeder::MAIN_FLOW_WKI,  self::CONFIRM, 74, 'FG-KAOS-01',   '180'],
        [DemoTransactionsSeeder::COMPLETED_WKI,  self::CONFIRM, 76, 'FG-CELANA-01', '254'],
        [DemoTransactionsSeeder::MAIN_FLOW_NEXA, self::CONFIRM, 78, 'FG-KAOS-01',   '400'],
        [DemoTransactionsSeeder::MAIN_FLOW_NEXA, self::CONFIRM, 80, 'FG-KAOS-01',   '150'],
        [DemoTransactionsSeeder::COMPLETED_NEXA, self::CONFIRM, 82, 'FG-KEMEJA-01', '155'],

        // Sudah disiapkan subcon, belum dikonfirmasi. Tidak menggerakkan stok
        // dan tidak menghitung sebagai pemenuhan.
        [DemoTransactionsSeeder::MAIN_FLOW_WKI, self::PENDING, 84, 'FG-KEMEJA-01', '100'],
    ];

    public function run(): void
    {
        if ($this->hasDemoShipments()) {
            return;
        }

        $now       = $this->now();
        $codes     = ServiceFactory::documentCodeService();
        $inventory = ServiceFactory::inventoryService();

        foreach (self::SHIPMENTS as [$scheduleCode, $status, $day, $fgCode, $qty]) {
            $transactionId = $this->idOf('transactions', ['code' => $scheduleCode]);
            $subconId      = $this->subconOfSchedule($transactionId);
            $actorId       = $this->subconActorFor($subconId);
            $mainProductId = $this->idOf('main_products', ['code' => $fgCode]);
            $stockRowId    = $inventory->resolveDetailId($subconId, $mainProductId, $actorId);
            $code          = $codes->next('delivery_product');

            $this->db->table('delivery_products')->insert([
                'code'           => $code,
                'date'           => DemoScenario::day($day),
                'transaction_id' => $transactionId,
                'status'         => $status,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $deliveryId = (int) $this->db->insertID();

            $price = $this->priceOf($mainProductId, $subconId);

            $this->db->table('delivery_product_details')->insert([
                'delivery_product_id' => $deliveryId,
                // Baris STOK FG milik subcon — `FgReceiptService` menelusurinya
                // untuk menemukan baris stok padanannya di IRC.
                'product_id'      => $stockRowId,
                'transaction_id'  => $transactionId,
                'qty'             => $qty,
                // Diisi `FgReceiptService::recordAcceptance()`, bukan di sini:
                // yang dikirim dan yang diterima adalah dua kejadian berbeda.
                'qty_received'  => 0,
                'qty_accepted'  => 0,
                'qty_rejected'  => 0,
                'price'         => $price,
                'price_service' => 0,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $detailId = (int) $this->db->insertID();

            if ($status !== self::CONFIRM) {
                continue;
            }

            $inventory->post(
                subconId: $subconId,
                mainProductId: $mainProductId,
                type: InventoryMovementType::FG_SHIPMENT,
                baseQty: '-' . $qty,
                documentType: DocumentType::DELIVERY_PRODUCT->value,
                documentId: $deliveryId,
                documentCode: $code,
                documentItemId: $detailId,
                actorId: $actorId,
            );
        }
    }

    // ---------------------------------------------------------------- bantuan

    private function priceOf(int $mainProductId, int $subconId): int
    {
        $row = $this->db->table('main_pricelist_details d')
            ->select('d.grand_total_price')
            ->join('main_pricelists p', 'p.id = d.main_pricelist_id')
            ->where('d.main_product_id', $mainProductId)
            ->where('p.subcon_id', $subconId)
            ->where('p.status', 1)
            ->get()->getRowArray();

        return $row === null ? 0 : (int) $row['grand_total_price'];
    }

    private function subconOfSchedule(int $transactionId): int
    {
        return (int) $this->db->table('transactions')
            ->select('subcon_id')
            ->where('id', $transactionId)
            ->get()->getRowArray()['subcon_id'];
    }

    private function subconActorFor(int $subconId): int
    {
        $code = (string) $this->db->table('subcons')
            ->select('code')
            ->where('id', $subconId)
            ->get()->getRowArray()['code'];

        return $this->idOf('users', ['username' => 'subcon.' . strtolower($code)]);
    }

    private function hasDemoShipments(): bool
    {
        return $this->db->table('delivery_products dp')
            ->join('transactions t', 't.id = dp.transaction_id')
            ->like('t.code', DemoScenario::MARKER, 'after')
            ->countAllResults() > 0;
    }
}
