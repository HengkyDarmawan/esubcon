<?php

namespace App\Controllers;

use App\Enums\InventoryMovementType;
use App\Enums\DocumentType;
use App\Enums\StockCondition;
use App\Support\ServiceFactory;
use App\Models\DeliveryProductModel;
use App\Models\DeliveryProductDetailModel;
use App\Models\Transactions;
use App\Models\TransactionDetail;
use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\SecondProductModel;
use App\Models\UnitConversionModel;
use App\Models\UnitModel;
use App\Models\SubconModel;

class DeliveryProduct extends BaseController
{
    protected $deliveryProductModel;
    protected $deliveryProductDetailModel;
    protected $transactionModel;
    protected $transactionDetailModel;
    protected $mainProductModel;
    protected $mainProductDetailModel;
    protected $secondProductModel;
    protected $unitConversionModel;
    protected $unitModel;
    protected $subconModel;

    public function __construct()
    {
        $this->deliveryProductModel = new DeliveryProductModel();
        $this->deliveryProductDetailModel = new DeliveryProductDetailModel();
        $this->transactionModel = new Transactions();
        $this->transactionDetailModel = new TransactionDetail();
        $this->mainProductModel = new MainProductModel();
        $this->mainProductDetailModel = new MainProductDetailModel();
        $this->secondProductModel = new SecondProductModel();
        $this->unitConversionModel = new UnitConversionModel();
        $this->unitModel = new UnitModel();
        $this->subconModel = new SubconModel();
    }

    /**
     * Konversi qty antar dua unit_id.
     *
     * Sebelum port 38 rumus rasionya ditulis ulang di sini. Enam salinan
     * seperti itu hidup berdampingan, dan dua di antaranya gagal diam-diam —
     * §7 meminta satu sumber kebenaran, §137 meminta salinannya dihapus.
     */
    private function convertByUnitIds($fromUnitId, $toUnitId, $quantity)
    {
        return ServiceFactory::unitConversionService()
            ->convertByUnitIds((float) $quantity, (int) $fromUnitId, (int) $toUnitId);
    }

    private function deliveryQtyToWarehouse(array $detail, int $warehouseUnitId): float
    {
        $qty = (float) $detail['qty'];

        if (!empty($detail['is_clone']) && !empty($detail['target_unit_id'])) {
            return (float) $this->convertByUnitIds(
                $detail['target_unit_id'],
                $warehouseUnitId,
                $qty
            );
        }

        return $qty;
    }

    private function getOrCreateSubconStockRow(int $mainProductId, int $subconId): array
    {
        $db = \Config\Database::connect();
        $row = $db->table('main_product_details')
            ->where('main_product_id', $mainProductId)
            ->where('subcon_id', $subconId)
            ->get()
            ->getRowArray();

        if ($row) {
            return $row;
        }

        $userId = session()->get('user_id');
        $now    = date('Y-m-d H:i:s');
        $db->table('main_product_details')->insert([
            'main_product_id' => $mainProductId,
            'subcon_id'       => $subconId,
            'quantity'        => 0,
            'created_by'      => $userId,
            'updated_by'      => $userId,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $newId = $db->insertID();

        return $db->table('main_product_details')
            ->where('id', $newId)
            ->get()
            ->getRowArray();
    }

    /**
     * Mutasi stok lewat buku besar persediaan (§59, §72, §102 — temuan C-08).
     *
     * Bentuk lamanya adalah baca-ubah-tulis tanpa kunci, dengan hasil negatif
     * dijepit menjadi nol:
     *
     *     $newQty = max((float) $row['quantity'] + $delta, 0);
     *
     * Penjepitan itu membuat kekurangan stok MENGUAP: angka di layar terlihat
     * wajar padahal material yang seharusnya ada tidak pernah ada. §60 meminta
     * selisih fisik dicatat sebagai penyesuaian yang bernama, bukan disembunyikan.
     *
     * `InventoryService` menolak saldo negatif dan mengunci barisnya lebih dulu.
     */
    private function postStockMovement(
        int $detailId,
        float $delta,
        InventoryMovementType $type,
        int $documentId,
        ?string $documentCode = null,
        ?int $documentItemId = null,
        ?string $note = null,
        StockCondition $condition = StockCondition::GOOD,
    ): void {
        if ($delta == 0.0) {
            return;
        }

        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $detailId,
            type: $type,
            baseQty: $delta,
            documentType: 'delivery_product',
            documentId: $documentId,
            documentCode: $documentCode,
            documentItemId: $documentItemId,
            note: $note,
            actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            condition: $condition,
        );
    }

    /** Resolve penjahit subcon_id for a detail's transaction_id, with caching. */
    private function resolveSubconId(int $txId, array &$cache): int
    {
        if (!isset($cache[$txId])) {
            $tx = $this->transactionModel->find($txId);
            $cache[$txId] = $tx ? (int) $tx['subcon_id'] : 0;
        }
        return $cache[$txId];
    }

    public function create()
    {
        $rules = [
            'date'    => 'required|valid_date',
            'details' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Validation failed');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $details = json_decode($this->request->getPost('details'), true);
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            // Collect unique transaction IDs from details
            $txIds = array_values(array_unique(array_filter(array_map(
                fn($d) => isset($d['transaction_id']) ? (int) $d['transaction_id'] : 0,
                $details
            ))));

            if (empty($txIds)) {
                throw new \Exception('Transaction ID is required in at least one detail');
            }

            $headerTxId = count($txIds) === 1 ? $txIds[0] : null;

            $deliveryId = $this->deliveryProductModel->insert([
                'date'           => $this->request->getPost('date'),
                'transaction_id' => $headerTxId,
                'status'         => 'pending',
            ]);
            if (!$deliveryId) {
                throw new \Exception('Failed to create delivery product');
            }

            $txSubconMap = [];
            $deductMap   = []; // [$mainProductId][$subconId] => qty

            foreach ($details as $detail) {
                if ((float) $detail['qty'] < 0) {
                    throw new \Exception('Qty tidak boleh minus.');
                }
                if ((float) $detail['qty'] <= 0) continue;

                $detailTxId = (int) ($detail['transaction_id'] ?? 0);
                if ($detailTxId <= 0) {
                    throw new \Exception('Transaction ID is required for each detail');
                }

                $penjahitSubconId = $this->resolveSubconId($detailTxId, $txSubconMap);
                if ($penjahitSubconId <= 0) {
                    throw new \Exception("Subcon tidak ditemukan untuk transaksi $detailTxId");
                }

                $penjahitDetailId = (int) $detail['original_product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris produk (id=$penjahitDetailId) tidak ditemukan");
                }

                $mainProductId   = (int) $penjahitRow['main_product_id'];
                $product         = $this->mainProductModel->find($mainProductId);
                if (!$product) {
                    throw new \Exception("Produk (main_product_id=$mainProductId) tidak ditemukan");
                }
                $warehouseUnitId = (int) $product['unit_id'];
                $qtyBase = $this->deliveryQtyToWarehouse($detail, $warehouseUnitId);

                $deductMap[$mainProductId][$penjahitSubconId] =
                    ($deductMap[$mainProductId][$penjahitSubconId] ?? 0) + $qtyBase;

                // §54, §64: satu kiriman FG boleh menggabung beberapa schedule,
                // jadi relasinya dicatat PER BARIS — bukan dari kolom header,
                // yang justru dikosongkan ketika sumbernya lebih dari satu.
                if ($detailTxId > 0) {
                    ServiceFactory::documentReferenceService()->link(
                        sourceType: DocumentType::TRANSACTION,
                        sourceId: (int) $detailTxId,
                        targetType: DocumentType::DELIVERY_PRODUCT,
                        targetId: (int) $deliveryId,
                        actorId: (int) (session()->get('user_id') ?? 0) ?: null,
                    );
                }

                $this->deliveryProductDetailModel->insert([
                    'delivery_product_id' => $deliveryId,
                    'product_id'          => $penjahitDetailId,
                    'transaction_id'      => $detailTxId,
                    'qty'                 => $qtyBase,
                    'qty_received'        => 0,
                    'price'               => 0,
                    'price_service'       => 0,
                ]);
            }

            foreach ($deductMap as $mainProductId => $subconQtyMap) {
                foreach ($subconQtyMap as $penjahitSubconId => $qtyBase) {
                    if ($qtyBase <= 0) continue;

                    $penjahitStock = $db->table('main_product_details')
                        ->where('main_product_id', $mainProductId)
                        ->where('subcon_id', $penjahitSubconId)
                        ->get()->getRowArray();

                    if (!$penjahitStock) {
                        $product = $this->mainProductModel->find($mainProductId);
                        throw new \Exception("Stok subcon penjahit untuk produk '{$product['name']}' belum ada.");
                    }
                    if ((float) $penjahitStock['quantity'] < $qtyBase) {
                        $product = $this->mainProductModel->find($mainProductId);
                        throw new \Exception(
                            "Stok subcon penjahit tidak cukup untuk produk '{$product['name']}'. "
                            . "Tersedia: " . number_format((float) $penjahitStock['quantity'], 3) . ", "
                            . "dibutuhkan: " . number_format($qtyBase, 3) . "."
                        );
                    }

                    $this->postStockMovement(
                        detailId: (int) $penjahitStock['id'],
                        delta: -$qtyBase,
                        type: InventoryMovementType::FG_SHIPMENT,
                        documentId: (int) $deliveryId,
                    );
                }
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to create delivery product');
            }

            try {
                \App\Support\ServiceFactory::deliveryProductSjPdfService()->saveToFile((int) $deliveryId);
            } catch (\Throwable $e) {
                log_message('warning', '[DeliveryProduct::create] PDF SJ: ' . $e->getMessage());
            }

            addLogHistory(session()->get('user_id'), 'CREATE', 'Delivery Product');
            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product created successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryProduct::create] ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', $this->friendlyError($e, 'DeliveryProduct::create', 'Surat jalan barang jadi gagal disimpan. Periksa kembali isian qty dan satuannya.'));
        }
    }

    public function update($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('delivery_product', $id, 'dashboard.deliveryproducts')) {
            return $denied;
        }
        $delivery = $this->deliveryProductModel->find($id);

        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery product not found');
        }
        if ($delivery['status'] === 'confirm') {
            return redirect()->back()->with('error', 'Cannot update confirmed delivery product');
        }

        $rules = [
            'date'    => 'required|valid_date',
            'details' => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Validation failed');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Step 1: revert old details' qty back to each penjahit subcon
            $oldDetails = $this->deliveryProductDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();

            $txSubconMap = [];
            foreach ($oldDetails as $oldDetail) {
                $detailTxId = (int) ($oldDetail['transaction_id'] ?? 0);
                if ($detailTxId <= 0) continue;

                $penjahitSubconId = $this->resolveSubconId($detailTxId, $txSubconMap);
                if (!$penjahitSubconId) continue;

                $penjahitRow = $this->mainProductDetailModel->find($oldDetail['product_id']);
                if (!$penjahitRow) continue;
                $mainProductId = (int) $penjahitRow['main_product_id'];
                // §66: dokumen yang dibatalkan/disunting tidak menghapus mutasinya;
                // stoknya dikembalikan lewat mutasi lawan yang berdiri sendiri.
                $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                $this->postStockMovement(
                    detailId: (int) $penjahitStock['id'],
                    delta: (float) $oldDetail['qty'],
                    type: InventoryMovementType::REVERSAL,
                    documentId: $id,
                    documentItemId: (int) $oldDetail['id'],
                    note: 'Pengembalian stok karena surat jalan FG disunting/dibatalkan.',
                );
            }

            $this->deliveryProductDetailModel->deleteByDeliveryId($id);

            // Step 2: parse and insert new details
            $details = json_decode($this->request->getPost('details'), true);
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            $txIds = array_values(array_unique(array_filter(array_map(
                fn($d) => isset($d['transaction_id']) ? (int) $d['transaction_id'] : 0,
                $details
            ))));
            $headerTxId = count($txIds) === 1 ? $txIds[0] : null;

            $this->deliveryProductModel->update($id, [
                'date'           => $this->request->getPost('date'),
                'transaction_id' => $headerTxId,
            ]);

            $txSubconMap = [];
            $deductMap   = [];

            foreach ($details as $detail) {
                if ((float) $detail['qty'] < 0) {
                    throw new \Exception('Qty tidak boleh minus.');
                }
                if ((float) $detail['qty'] <= 0) continue;

                $detailTxId = (int) ($detail['transaction_id'] ?? 0);
                if ($detailTxId <= 0) throw new \Exception('Transaction ID required in detail');

                $penjahitSubconId = $this->resolveSubconId($detailTxId, $txSubconMap);

                $penjahitDetailId = (int) $detail['original_product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) throw new \Exception("Baris produk (id=$penjahitDetailId) tidak ditemukan");

                $mainProductId   = (int) $penjahitRow['main_product_id'];
                $product         = $this->mainProductModel->find($mainProductId);
                $warehouseUnitId = (int) $product['unit_id'];
                $qtyBase = $this->deliveryQtyToWarehouse($detail, $warehouseUnitId);

                $deductMap[$mainProductId][$penjahitSubconId] =
                    ($deductMap[$mainProductId][$penjahitSubconId] ?? 0) + $qtyBase;

                $this->deliveryProductDetailModel->insert([
                    'delivery_product_id' => $id,
                    'product_id'          => $penjahitDetailId,
                    'transaction_id'      => $detailTxId,
                    'qty'                 => $qtyBase,
                    'qty_received'        => 0,
                    'price'               => 0,
                    'price_service'       => 0,
                ]);
            }

            foreach ($deductMap as $mainProductId => $subconQtyMap) {
                foreach ($subconQtyMap as $penjahitSubconId => $qtyBase) {
                    if ($qtyBase <= 0) continue;
                    $penjahitStock = $db->table('main_product_details')
                        ->where('main_product_id', $mainProductId)
                        ->where('subcon_id', $penjahitSubconId)
                        ->get()->getRowArray();
                    if (!$penjahitStock) {
                        $product = $this->mainProductModel->find($mainProductId);
                        throw new \Exception("Stok subcon penjahit untuk produk '{$product['name']}' belum ada.");
                    }
                    if ((float) $penjahitStock['quantity'] < $qtyBase) {
                        $product = $this->mainProductModel->find($mainProductId);
                        throw new \Exception("Stok subcon penjahit tidak cukup untuk produk '{$product['name']}'.");
                    }
                    $this->postStockMovement(
                        detailId: (int) $penjahitStock['id'],
                        delta: -$qtyBase,
                        type: InventoryMovementType::FG_SHIPMENT,
                        documentId: (int) $id,
                    );
                }
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to update delivery product');
            }

            addLogHistory(session()->get('user_id'), 'UPDATE', 'Delivery Product');
            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product updated successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryProduct::update] ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', $this->friendlyError($e, 'DeliveryProduct::update', 'Surat jalan barang jadi gagal diperbarui. Periksa kembali isian qty dan satuannya.'));
        }
    }

    public function delete($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('delivery_product', $id, 'dashboard.deliveryproducts')) {
            return $denied;
        }
        $delivery = $this->deliveryProductModel->find($id);

        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery product not found');
        }
        if ($delivery['status'] === 'confirm') {
            return redirect()->back()->with('error', 'Cannot delete confirmed delivery product');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $oldDetails = $this->deliveryProductDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();

            $txSubconMap = [];
            foreach ($oldDetails as $oldDetail) {
                $detailTxId = (int) ($oldDetail['transaction_id'] ?? 0);
                if ($detailTxId <= 0) continue;

                $penjahitSubconId = $this->resolveSubconId($detailTxId, $txSubconMap);
                if (!$penjahitSubconId) continue;

                $penjahitRow = $this->mainProductDetailModel->find($oldDetail['product_id']);
                if (!$penjahitRow) continue;
                $mainProductId = (int) $penjahitRow['main_product_id'];
                // §66: dokumen yang dibatalkan/disunting tidak menghapus mutasinya;
                // stoknya dikembalikan lewat mutasi lawan yang berdiri sendiri.
                $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                $this->postStockMovement(
                    detailId: (int) $penjahitStock['id'],
                    delta: (float) $oldDetail['qty'],
                    type: InventoryMovementType::REVERSAL,
                    documentId: $id,
                    documentItemId: (int) $oldDetail['id'],
                    note: 'Pengembalian stok karena surat jalan FG disunting/dibatalkan.',
                );
            }

            $this->deliveryProductDetailModel->deleteByDeliveryId($id);
            $this->deliveryProductModel->delete($id);

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to delete delivery product');
            }

            addLogHistory(session()->get('user_id'), 'DELETE', 'Delivery Product');
            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product deleted successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', $this->friendlyError($e, 'DeliveryProduct::delete', 'Surat jalan barang jadi gagal dihapus.'));
        }
    }

    public function updateStatus($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('delivery_product', $id, 'dashboard.deliveryproducts')) {
            return $denied;
        }
        $delivery = $this->deliveryProductModel->find($id);
        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery product not found');
        }
        if ($delivery['status'] === 'confirm') {
            return redirect()->back()->with('error', 'Cannot approve confirmed delivery product');
        }

        $detailsJson = $this->request->getPost('details');
        if (!$detailsJson) {
            return redirect()->back()->with('error', 'Received quantities are required');
        }
        $receivedDetails = json_decode($detailsJson, true);
        if (!is_array($receivedDetails) || empty($receivedDetails)) {
            return redirect()->back()->with('error', 'Invalid received quantities data');
        }

        $mainSubcon = $this->subconModel->getMain();
        if (!$mainSubcon) {
            return redirect()->back()->with('error', 'Subcon utama (PT IRC) belum diset.');
        }

        // Key per id baris delivery detail, bukan product_id: satu produk bisa
        // muncul di >1 baris (mis. dari beberapa transaksi / clone) sehingga
        // key product_id akan saling menimpa dan salah membandingkan qty.
        $receivedMap = [];
        $acceptedMap = [];
        foreach ($receivedDetails as $r) {
            $receivedMap[(int) $r['detail_id']] = (float) $r['qty_received'];

            // §57: kolom terpisah bila form sudah mengirimkannya. Selama belum,
            // seluruh yang diterima dianggap diterima baik — perilaku hari ini.
            if (isset($r['qty_accepted']) && $r['qty_accepted'] !== '') {
                $acceptedMap[(int) $r['detail_id']] = (float) $r['qty_accepted'];
            }
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // §72: kunci dokumennya lebih dulu. Statusnya belum boleh disetel
            // di sini — guard `checkDeliveryStatus` menolak menyunting detail
            // begitu induknya `confirm` — jadi yang menyerialkan dua permintaan
            // bersamaan adalah kunci baris ini, bukan statusnya.
            ServiceFactory::documentFinalityService()->lockDocument(
                \App\Enums\DocumentType::DELIVERY_PRODUCT,
                (int) $id,
            );

            // Status di-confirm di akhir (setelah detail diupdate) agar guard
            // checkDeliveryStatus pada DeliveryProductDetailModel tidak menolak
            // update qty_received karena induknya masih 'pending'.
            $deliveryDetails = $this->deliveryProductDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();

            $txSubconMap = [];

            foreach ($deliveryDetails as $detail) {
                $detailTxId = (int) ($detail['transaction_id'] ?? 0);
                $penjahitSubconId = $detailTxId > 0
                    ? $this->resolveSubconId($detailTxId, $txSubconMap)
                    : 0;

                $penjahitDetailId = (int) $detail['product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris produk (id=$penjahitDetailId) tidak ditemukan");
                }
                $mainProductId   = (int) $penjahitRow['main_product_id'];
                $product         = $this->mainProductModel->find($mainProductId);

                $qtyDeliveredBase   = (float) $detail['qty'];
                $qtyReceivedBase    = (float) ($receivedMap[(int) $detail['id']] ?? 0);

                if ($qtyReceivedBase < 0) {
                    throw new \Exception(
                        "Qty diterima tidak boleh minus untuk produk '{$product['name']}'."
                    );
                }

                if ($qtyReceivedBase > $qtyDeliveredBase + 1e-9) {
                    throw new \Exception(
                        "Qty diterima ($qtyReceivedBase) tidak boleh lebih besar dari qty delivery ($qtyDeliveredBase) untuk produk '{$product['name']}'."
                    );
                }

                // §57: qty yang DITERIMA BAIK dapat lebih kecil daripada yang
                // diterima fisik. Selama layar penerimaan belum punya kolomnya,
                // seluruh yang diterima dianggap diterima baik — sama seperti
                // perilaku hari ini, dan itu pula yang di-backfill ke baris lama.
                $qtyAcceptedBase = (float) ($acceptedMap[(int) $detail['id']] ?? $qtyReceivedBase);

                if ($qtyAcceptedBase > $qtyReceivedBase + 1e-9) {
                    throw new \Exception(
                        "Qty diterima baik ($qtyAcceptedBase) tidak boleh lebih besar dari qty diterima fisik "
                        . "($qtyReceivedBase) untuk produk '{$product['name']}'. "
                        . 'Barang tidak dapat bertambah di dalam pemeriksaan.'
                    );
                }

                $qtyRejectedBase = $qtyReceivedBase - $qtyAcceptedBase;

                $this->deliveryProductDetailModel->update($detail['id'], [
                    'qty_received' => $qtyReceivedBase,
                    'qty_accepted' => $qtyAcceptedBase,
                    'qty_rejected' => $qtyRejectedBase,
                ]);

                // §57: yang menambah stok FG IRC HANYALAH yang diterima baik.
                // Menambahkan yang ditolak berarti stok baik bertambah dari
                // barang yang justru dinyatakan tidak layak (§58).
                $mainStock = $this->getOrCreateSubconStockRow($mainProductId, (int) $mainSubcon['id']);
                $this->postStockMovement(
                    detailId: (int) $mainStock['id'],
                    delta: $qtyAcceptedBase,
                    type: InventoryMovementType::FG_RECEIPT_IRC,
                    documentId: $id,
                    documentItemId: (int) $detail['id'],
                );

                // §58: yang ditolak masuk karantina — bukan stok baik, bukan
                // pula lenyap. Nasibnya diputuskan kemudian secara sadar.
                //
                // Baris `fg_rejections` mencatat FAKTA penolakannya; mutasi ke
                // kondisi KARANTINA yang memberinya SALDO. Tanpa yang kedua,
                // barangnya ada di gudang IRC tetapi tidak ada di mana pun
                // menurut ledger: subcon berkurang 10, IRC bertambah 8, dan dua
                // sisanya menguap tanpa satu pun angka yang menunjukkannya.
                if ($qtyRejectedBase > 1e-9) {
                    $db->table('fg_rejections')->insert([
                        'delivery_product_detail_id' => (int) $detail['id'],
                        'qty'                        => $qtyRejectedBase,
                        'disposition'                => \App\Enums\FgRejectionDisposition::QUARANTINE->value,
                        'created_by'                 => session()->get('user_id'),
                        'created_at'                 => date('Y-m-d H:i:s'),
                        'updated_at'                 => date('Y-m-d H:i:s'),
                    ]);

                    $this->postStockMovement(
                        detailId: (int) $mainStock['id'],
                        delta: $qtyRejectedBase,
                        type: InventoryMovementType::FG_RECEIPT_IRC,
                        documentId: $id,
                        documentItemId: (int) $detail['id'],
                        note: 'Diterima fisik namun ditolak QC — ditahan di karantina sampai nasibnya diputuskan (§58).',
                        condition: StockCondition::QUARANTINE,
                    );
                }

                // Selisih kirim-terima dikembalikan ke stok penjahit.
                $diff = $qtyDeliveredBase - $qtyReceivedBase;
                if ($diff > 0 && $penjahitSubconId > 0) {
                    $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                    $this->postStockMovement(
                        detailId: (int) $penjahitStock['id'],
                        delta: $diff,
                        type: InventoryMovementType::REVERSAL,
                        documentId: $id,
                        documentItemId: (int) $detail['id'],
                        note: 'Selisih antara qty dikirim dan qty diterima IRC dikembalikan ke stok subcon.',
                    );
                }
            }

            // §72, §102: perebutan, bukan sekadar penyetelan. Bila permintaan
            // lain sudah mengonfirmasi dokumen ini lebih dulu, tidak ada baris
            // yang berubah dan seluruh pekerjaan di atas ikut dibatalkan.
            ServiceFactory::documentFinalityService()->claimFinal(
                type: \App\Enums\DocumentType::DELIVERY_PRODUCT,
                id: (int) $id,
                finalState: 'confirm',
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to approve delivery product');
            }

            try {
                \App\Support\ServiceFactory::deliveryProductPoGrPdfService()->saveToFile((int) $id);
            } catch (\Throwable $e) {
                log_message('warning', '[DeliveryProduct::updateStatus] PDF PO GR: ' . $e->getMessage());
            }

            addLogHistory(session()->get('user_id'), 'APPROVE', 'Delivery Product');
            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product approved successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryProduct::updateStatus] ' . $e->getMessage());
            return redirect()->back()->with('error', $this->friendlyError($e, 'DeliveryProduct::updateStatus', 'Penerimaan barang jadi gagal dikonfirmasi. Periksa kembali qty diterima dan hasil penilaiannya.'));
        }
    }

    public function getMultiTransactionDetails()
    {
        $txIds = $this->request->getGet('transaction_ids') ?? [];

        if (empty($txIds)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No transaction IDs provided']);
        }

        try {
            $db     = \Config\Database::connect();
            $result = [];

            foreach ($txIds as $txId) {
                $txId = (int) $txId;
                if ($txId <= 0) continue;

                // §5: id datang dari GET. Baris milik subcon lain dilewati
                // diam-diam, bukan ditolak — supaya keberadaannya tidak dapat
                // disimpulkan dari beda jawabannya.
                if (! $this->scope()->allowsDocument('transaction', $txId)) {
                    continue;
                }

                $transaction = $db->table('transactions')->where('id', $txId)->get()->getRowArray();
                if (!$transaction) continue;

                $rawDetails = $db->query("
                    SELECT td.id, td.qty,
                           COALESCE(mpd.id,       mpd_fb.id)       AS product_id,
                           COALESCE(mpd.id,       mpd_fb.id)       AS mpd_id,
                           COALESCE(mpd.quantity, mpd_fb.quantity) AS products_quantity,
                           COALESCE(mp.name,      mp_fb.name)      AS product_name,
                           COALESCE(mp.code,      mp_fb.code)      AS product_code,
                           COALESCE(u.name,       u_fb.name)       AS unit_name,
                           COALESCE(u.id,         u_fb.id)         AS unit_id
                    FROM transaction_details td
                    JOIN transactions t ON t.id = td.transaction_id
                    LEFT JOIN main_product_details mpd
                        ON mpd.id = td.product_id AND COALESCE(td.product_id, 0) > 0
                    LEFT JOIN main_products mp  ON mp.id  = mpd.main_product_id
                    LEFT JOIN units u           ON u.id   = mp.unit_id
                    LEFT JOIN main_products mp_fb
                        ON mp_fb.code = td.code AND mpd.id IS NULL
                    LEFT JOIN main_product_details mpd_fb
                        ON mpd_fb.main_product_id = mp_fb.id
                       AND mpd_fb.subcon_id = t.subcon_id AND mpd.id IS NULL
                    LEFT JOIN units u_fb ON u_fb.id = mp_fb.unit_id AND mpd.id IS NULL
                    WHERE td.transaction_id = ?
                ", [$txId])->getResultArray();

                $transaction['details'] = [];

                foreach ($rawDetails as $det) {
                    if (empty($det['mpd_id'])) continue;

                    // §56: pemenuhan schedule dihitung dari yang DITERIMA BAIK,
                    // bukan yang diterima fisik. Sebelumnya memakai
                    // `qty_received`, sehingga barang yang ditolak IRC tetap
                    // terhitung memenuhi schedule (§57).
                    //
                    // COALESCE ke `qty_received` menjaga baris lama yang
                    // `qty_accepted`-nya belum terisi — pada baris itu keduanya
                    // memang sama, karena sistem lama tidak pernah menolak.
                    $delivered = (float) $db->query("
                        SELECT COALESCE(SUM(COALESCE(dpd.qty_accepted, dpd.qty_received)), 0) AS total
                        FROM delivery_product_details dpd
                        JOIN delivery_products dp ON dp.id = dpd.delivery_product_id
                        WHERE dpd.product_id = ? AND dpd.transaction_id = ? AND dp.status = 'confirm'
                    ", [(int) $det['product_id'], $txId])->getRow()->total;

                    $ordered = (float) ($det['qty'] ?? 0);
                    if ($ordered <= 0) {
                        $ordered = (float) ($det['products_quantity'] ?? 0);
                    }

                    $transaction['details'][] = [
                        'id'            => $det['id'],
                        'product_id'    => $det['product_id'],
                        'qty'           => $det['qty'],
                        'delivered_qty' => $delivered,
                        'remaining_qty' => max($ordered - $delivered, 0),
                        'product'       => [
                            'code'              => $det['product_code'],
                            'name'              => $det['product_name'],
                            'unit_name'         => $det['unit_name'],
                            'unit_id'           => $det['unit_id'],
                            'products_quantity' => $det['products_quantity'],
                        ],
                    ];
                }

                $result[$txId] = $transaction;
            }

            return $this->response->setJSON(['success' => true, 'data' => $result]);

        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'message' => $this->friendlyError($e, 'DeliveryProduct::ajax', 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.')]);
        }
    }

    public function getTransactionDetails()
    {
        $transactionId = $this->request->getGet('transaction_id');

        if (!$transactionId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Transaction ID is required',
            ]);
        }

        if ($denied = $this->denyJsonUnlessOwns('transaction', $transactionId)) {
            return $denied;
        }

        try {
            $transaction = $this->transactionModel->getWithDetails($transactionId);

            if (!$transaction) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transaction not found',
                ]);
            }

            $db = \Config\Database::connect();
            foreach ($transaction['details'] as &$detail) {
                $productId = (int) $detail['product_id'];

                // §56, §57: lihat catatan pada query serupa di atas — yang
                // dihitung adalah qty diterima baik.
                $row = $db->query("
                    SELECT COALESCE(SUM(COALESCE(dpd.qty_accepted, dpd.qty_received)), 0) as total
                    FROM delivery_product_details dpd
                    JOIN delivery_products dp ON dp.id = dpd.delivery_product_id
                    WHERE dpd.product_id = ?
                      AND dpd.transaction_id = ?
                      AND dp.status = 'confirm'
                ", [$productId, (int) $transactionId])->getRow();

                $delivered = (float) ($row->total ?? 0);
                $ordered   = (float) ($detail['product']['products_quantity'] ?? 0);
                $detail['delivered_qty'] = $delivered;
                $detail['remaining_qty'] = max($ordered - $delivered, 0);
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $transaction,
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $this->friendlyError($e, 'DeliveryProduct::ajax', 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.'),
            ]);
        }
    }

    public function getDeliveryDetails()
    {
        $deliveryId = $this->request->getGet('delivery_id');

        if (!$deliveryId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Delivery ID is required',
            ]);
        }

        if ($denied = $this->denyJsonUnlessOwns('delivery_product', $deliveryId)) {
            return $denied;
        }

        try {
            $delivery = $this->deliveryProductModel->getWithDetails($deliveryId);

            if (!$delivery) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Delivery not found',
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $delivery,
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $this->friendlyError($e, 'DeliveryProduct::ajax', 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.'),
            ]);
        }
    }

    public function getUnitConversions()
    {
        $unitId = $this->request->getGet('unit_id');

        if (!$unitId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unit ID is required',
            ]);
        }

        try {
            $conversions1 = $this->unitConversionModel
                ->select('unit_conversions.*, units.name as unit_name')
                ->join('units', 'units.id = unit_conversions.unit_id2')
                ->where('unit_conversions.unit_id', $unitId)
                ->findAll();

            $conversions2 = $this->unitConversionModel
                ->select('unit_conversions.*, units.name as unit_name')
                ->join('units', 'units.id = unit_conversions.unit_id')
                ->where('unit_conversions.unit_id2', $unitId)
                ->findAll();

            $conversions = [];

            foreach ($conversions1 as $conv) {
                $conversions[] = [
                    'target_unit_id'   => $conv['unit_id2'],
                    'target_unit_name' => $conv['unit_name'],
                    'ratio_from'       => $conv['ratio'],
                    'ratio_to'         => $conv['ratio2'],
                    'description'      => $conv['ratio'] . ' : ' . $conv['ratio2'],
                ];
            }

            foreach ($conversions2 as $conv) {
                $conversions[] = [
                    'target_unit_id'   => $conv['unit_id'],
                    'target_unit_name' => $conv['unit_name'],
                    'ratio_from'       => $conv['ratio2'],
                    'ratio_to'         => $conv['ratio'],
                    'description'      => $conv['ratio2'] . ' : ' . $conv['ratio'],
                ];
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $conversions,
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $this->friendlyError($e, 'DeliveryProduct::ajax', 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.'),
            ]);
        }
    }
}
