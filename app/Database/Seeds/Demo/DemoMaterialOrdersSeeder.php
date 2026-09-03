<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Services\UnitConversionService;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * PO material — pesanan bahan dari IRC kepada pemasok (AUDIT_AND_REFACTOR.md §30, §31).
 *
 * ---------------------------------------------------------------------------
 * DUA JEBAKAN NAMA YANG HARUS DIKETAHUI SEBELUM MEMBACA KODE INI
 *
 * 1. **`material_orders.purchase_order_id` menyimpan id TRANSAKSI**, bukan id
 *    `purchase_orders`. Namanya berbohong. Buktinya bukan tebakan:
 *    `CompanyScopeService::OWNERSHIP` (baris 288) menelusurinya sebagai
 *    `['purchase_order_id', 'transaction']`, dan
 *    `MaterialOrderRepository::findHeaderIdByTransaction(int $purchaseOrderId)`
 *    menamai parameternya sendiri demikian. Seeder ini mengikuti KENYATAAN itu:
 *    kalau ia mengisi id `purchase_orders` yang "benar" menurut nama kolomnya,
 *    seluruh pemeriksaan kepemilikan dokumen akan gagal tertutup dan PO-nya
 *    tidak terlihat oleh siapa pun.
 *
 * 2. **`material_orders.status` tidak sejalan dengan enumnya.**
 *    `App\Enums\MaterialOrderStatus` mendaftarkan `pending|confirmed|received|cancelled`,
 *    sedangkan CHECK `chk_material_orders_status` hanya mengizinkan
 *    `pending|ordered|delivered|cancelled`, dan tidak ada migration yang
 *    melebarkannya. Menulis `MaterialOrderStatus::CONFIRMED->value` akan DITOLAK
 *    database. Karena itu nilai di bawah diambil dari CHECK, bukan dari enum —
 *    dan ketidaksesuaian itu sendiri layak diperbaiki tersendiri, bukan disamarkan
 *    di seeder.
 *
 * 3. **`material_order_details.material_id` dibaca DUA CARA yang bertentangan.**
 *    `MaterialReceiptService::outstandingByOrderLine()` (baris 149-151)
 *    menggabungnya sebagai `main_product_details.id`, dan memang harus begitu:
 *    subquery penerimaannya membandingkan kolom itu langsung dengan
 *    `delivery_material_details.material_id`, yang jelas-jelas baris stok.
 *    Sebaliknya `MaterialOrderDetailRepository::priceLine()` menyerahkannya ke
 *    `PricingService` sebagai `ITEM_MATERIAL`, yang menelusuri tabel LAMA
 *    `materials`. Keduanya tidak mungkin benar sekaligus.
 *
 *    Seeder ini mengikuti pembacaan PERTAMA — itulah yang membuat laporan sisa
 *    kewajiban dan pencocokan penerimaan bekerja. Akibatnya `priceLine()` akan
 *    mencari id itu di `materials`, tidak menemukannya, lalu diam-diam
 *    mempertahankan nilai dasar. Karena snapshot komersial §14/§82 tetap
 *    diperlukan, seeder menghitungnya SENDIRI lewat `PricingService` dengan id
 *    `materials` yang benar, lalu menuliskannya ke baris yang sama.
 * ---------------------------------------------------------------------------
 */
final class DemoMaterialOrdersSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * Naskah PO. [kode schedule, status, hari, [kode material => [qty, unit]]]
     *
     * Status memakai kosakata CHECK database — lihat jebakan (2) di docblock.
     */
    private const ORDERS = [
        [DemoTransactionsSeeder::MAIN_FLOW_WKI, 'ordered', 22, [
            'MAT-KAIN-CTN' => ['260', 'kg'],
            'MAT-BENANG'   => ['32000', 'gram'],
            'CMP-PEWARNA'  => ['3600', 'gram'],
        ]],
        [DemoTransactionsSeeder::MAIN_FLOW_NEXA, 'delivered', 27, [
            'MAT-KAIN-CTN'  => ['150', 'kg'],
            'MAT-RESLETING' => ['700', 'pcs'],
        ]],
        ['DEMO-SCH-WKI-02', 'pending', 12, [
            'MAT-KAIN-DRIL' => ['320', 'kg'],
            'MAT-KANCING'   => ['3000', 'pcs'],
        ]],
        // PO yang dibatalkan bersama schedule-nya. Layar PO perlu contoh baris
        // yang tidak lagi menuntut pengiriman.
        ['DEMO-SCH-WKI-06', 'cancelled', 36, [
            'MAT-KAIN-CTN' => ['60', 'kg'],
        ]],
    ];

    public function run(): void
    {
        if (DemoScenario::alreadySeeded($this->db, 'purchase_orders', 'po_number', DemoScenario::MARKER)) {
            return;
        }

        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'principal.irc']);

        $this->seedPurchaseOrders($now);

        $orders  = ServiceFactory::materialOrderRepository();
        $details = ServiceFactory::materialOrderDetailRepository();

        foreach (self::ORDERS as [$scheduleCode, $status, $day, $lines]) {
            $transactionId = $this->idOf('transactions', ['code' => $scheduleCode]);
            $subconId      = $this->subconOfSchedule($transactionId);

            // Lihat jebakan (1): yang diisi adalah id transaksi.
            $orderId = $orders->createPending($transactionId, $createdBy, DemoScenario::day($day));

            $total = 0.0;

            foreach ($lines as $materialCode => [$qty, $unitName]) {
                $unitPrice  = $this->unitPriceOf($materialCode, $subconId);
                $stockRowId = ServiceFactory::inventoryService()->resolveDetailId(
                    $subconId,
                    $this->idOf('main_products', ['code' => $materialCode]),
                );

                $lineId = $details->recordLine(
                    materialOrderId: $orderId,
                    productId: $this->anyLegacyProduct($subconId),
                    // Lihat jebakan (3): baris STOK, bukan katalog lama.
                    materialId: $stockRowId,
                    quantityNeeded: (float) $qty,
                    quantityOrdered: (float) $qty,
                    // Satuan PO sengaja disamakan dengan satuan gudang. Bila
                    // berbeda, `outstandingByOrderLine()` menolak mengurangkannya
                    // dan melaporkannya sebagai UNKNOWN_UNIT_MISMATCH (§10, §149)
                    // — benar sebagai perilaku, tetapi bukan contoh data sehat.
                    unit: $unitName,
                    unitPrice: $unitPrice,
                    unitStock: $unitName,
                    pricingUnitId: null,
                );

                $this->writePriceSnapshot($lineId, $materialCode, $subconId, (float) $qty, $unitName, $unitPrice);

                $total += (float) $qty * $unitPrice;
            }

            $this->db->table('material_orders')->where('id', $orderId)->update([
                'status'           => $status,
                'supplier_name'    => 'PT Sumber Tekstil Nusantara',
                'supplier_contact' => '(021) 5501234 / purchasing@sumbertekstil.co.id',
                'expected_delivery' => DemoScenario::day($day + 7),
                'total_amount'     => $total,
                'notes'            => sprintf('PO material untuk %s.', $scheduleCode),
                'approved_by'      => $status === 'pending' ? null : $createdBy,
                'approved_at'      => $status === 'pending' ? null : $now,
                'updated_at'       => $now,
            ]);

            $this->alignDetailStatus($orderId, $status, $now);

            if ($scheduleCode === DemoTransactionsSeeder::MAIN_FLOW_WKI) {
                $this->closeRequestAsPo($orderId, $createdBy);
                $this->reserveStock($orderId, $transactionId, $subconId, $now);
            }
        }
    }

    // -------------------------------------------------------- purchase order

    /**
     * `purchase_orders` berdiri sendiri: tidak satu pun `material_orders` menunjuk
     * ke sini (lihat jebakan 1). Tabelnya tetap diisi karena punya layar sendiri,
     * dan layar kosong tidak dapat diuji.
     */
    private function seedPurchaseOrders(string $now): void
    {
        $rows = [
            ['DEMO-PO-2601', 'DEMO-PR-2601', 'confirmed', 18_500_000.0],
            ['DEMO-PO-2602', 'DEMO-PR-2602', 'draft',      7_250_000.0],
        ];

        foreach ($rows as $i => [$poNumber, $prNumber, $status, $subtotal]) {
            $tax = round($subtotal * 0.11, 2);

            $this->upsert('purchase_orders', ['po_number' => $poNumber], [
                'pr_number'        => $prNumber,
                'po_date'          => DemoScenario::day(10 + $i * 5),
                'delivery_date'    => DemoScenario::day(20 + $i * 5),
                'delivery_address' => 'Kawasan Industri Jatake Blok C-12, Tangerang',
                'payment_terms'    => 'Net 30 hari',
                'subtotal'         => $subtotal,
                'tax_percentage'   => 11,
                'tax_amount'       => $tax,
                'total_amount'     => $subtotal + $tax,
                'currency'         => 'IDR',
                'status'           => $status,
                'buyer_name'       => 'PT IRC INOAC INDONESIA',
                'buyer_detail'     => 'Departemen Purchasing',
                'is_draft'         => $status === 'draft',
                'notes'            => 'Dokumen dataset demo.',
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
    }

    // ------------------------------------------------------------- pendukung

    /**
     * Status baris mengikuti status kepalanya, dengan satu pengecualian yang
     * disengaja: PO yang sudah `delivered` diberi satu baris `partial` supaya
     * layar sisa penerimaan (§31) punya sesuatu untuk ditampilkan.
     */
    private function alignDetailStatus(int $orderId, string $headerStatus, string $now): void
    {
        $lineStatus = match ($headerStatus) {
            'pending'   => 'pending',
            'ordered'   => 'ordered',
            'delivered' => 'completed',
            'cancelled' => 'cancelled',
            default     => 'pending',
        };

        $this->db->table('material_order_details')
            ->where('material_order_id', $orderId)
            ->update(['status' => $lineStatus, 'updated_at' => $now]);

        if ($headerStatus !== 'delivered') {
            return;
        }

        $first = $this->db->table('material_order_details')
            ->select('id')
            ->where('material_order_id', $orderId)
            ->orderBy('id')
            ->get()->getRowArray();

        $this->db->table('material_order_details')->where('id', $first['id'])->update([
            'status'         => 'partial',
            'notes_received' => 'Baru sebagian yang tiba; sisanya dijadwalkan ulang pemasok.',
            'updated_at'     => $now,
        ]);
    }

    /**
     * Tutup permintaan material yang menjadi PO ini (§63, §64).
     *
     * Dilakukan lewat `markConvertedToPo()` supaya relasi dokumennya ikut tercatat
     * di `document_references` — tanpa itu rantai telusurnya putus di sini.
     */
    private function closeRequestAsPo(int $materialOrderId, int $actorId): void
    {
        $requestId = DemoMaterialRequestsSeeder::pendingPoRequest($this->db);

        if ($requestId === null) {
            return;
        }

        ServiceFactory::materialRequestService()->markConvertedToPo($requestId, $materialOrderId, $actorId);
    }

    /**
     * Reservasi stok (§22): bahan yang sudah dijanjikan untuk sebuah schedule
     * tidak boleh terhitung tersedia untuk schedule lain.
     *
     * `stock_reservations.material_id` menunjuk `main_product_details` — baris
     * stok, bukan katalog. Satu reservasi sengaja sudah dilepas, supaya kedua
     * keadaan tabel ini punya contoh.
     */
    private function reserveStock(int $orderId, int $transactionId, int $subconId, string $now): void
    {
        $lines = $this->db->table('material_order_details')
            ->select('id, quantity_ordered')
            ->where('material_order_id', $orderId)
            ->orderBy('id')
            ->get()->getResultArray();

        $codes = ['MAT-KAIN-CTN', 'MAT-BENANG', 'CMP-PEWARNA'];

        foreach ($lines as $i => $line) {
            if (! isset($codes[$i])) {
                break;
            }

            $released = $i === 2;

            $this->db->table('stock_reservations')->insert([
                'material_id' => ServiceFactory::inventoryService()->resolveDetailId(
                    $subconId,
                    $this->idOf('main_products', ['code' => $codes[$i]]),
                ),
                'transaction_id'           => $transactionId,
                'material_order_detail_id' => (int) $line['id'],
                'qty_reserved'             => $line['quantity_ordered'],
                'status'                   => $released ? 'released' : 'active',
                'released_reason'          => $released ? 'schedule_revised' : null,
                'released_at'              => $released ? $now : null,
                'created_at'               => $now,
                'updated_at'               => $now,
            ]);
        }
    }

    // ---------------------------------------------------------------- bantuan

    private function subconOfSchedule(int $transactionId): int
    {
        return (int) $this->db->table('transactions')
            ->select('subcon_id')
            ->where('id', $transactionId)
            ->get()->getRowArray()['subcon_id'];
    }

    /**
     * Hitung snapshot komersial baris PO, lalu tuliskan ke barisnya.
     *
     * `PricingService::quote()` menelusuri satuan lewat tabel LAMA `materials`
     * (`UnitConversionService::baseUnitIdFor()`, baris 359-362), jadi yang
     * diserahkan padanya adalah id `materials` — BUKAN id yang tersimpan di
     * `material_order_details.material_id`. Pemisahan itu disengaja; lihat
     * jebakan (3) di docblock kelas.
     */
    private function writePriceSnapshot(
        int $lineId,
        string $materialCode,
        int $subconId,
        float $qty,
        string $unitName,
        float $unitPrice,
    ): void {
        $pricingUnitId = $this->pricingUnitOf($materialCode, $subconId);

        if ($pricingUnitId === null) {
            return;
        }

        $pricing = ServiceFactory::pricingService();

        $columns = $pricing->toDetailColumns($pricing->quote(
            itemType: UnitConversionService::ITEM_MATERIAL,
            itemId: $this->idOf('materials', ['code' => $materialCode, 'subcon_id' => $subconId]),
            qty: $qty,
            transactionUnitId: $this->idOf('units', ['name' => $unitName]),
            unitPrice: $unitPrice,
            pricingUnitId: $pricingUnitId,
        ));

        $this->db->table('material_order_details')->where('id', $lineId)->update($columns);
    }

    /** Baris PO menuntut sebuah produk; dipakai yang pertama milik subcon ini. */
    private function anyLegacyProduct(int $subconId): int
    {
        return $this->idOf('products', ['code' => 'FG-KAOS-01', 'subcon_id' => $subconId]);
    }

    private function unitPriceOf(string $materialCode, int $subconId): float
    {
        $row = $this->db->table('pricelists')
            ->select('price')
            ->where(['code' => 'PRC-' . $materialCode, 'subcon_id' => $subconId])
            ->get()->getRowArray();

        if ($row === null) {
            throw new RuntimeException("DemoMaterialOrdersSeeder: harga {$materialCode} belum ada.");
        }

        return (float) $row['price'];
    }

    private function pricingUnitOf(string $materialCode, int $subconId): ?int
    {
        $row = $this->db->table('pricelists')
            ->select('pricing_unit_id')
            ->where(['code' => 'PRC-' . $materialCode, 'subcon_id' => $subconId])
            ->get()->getRowArray();

        return $row === null || $row['pricing_unit_id'] === null ? null : (int) $row['pricing_unit_id'];
    }
}
