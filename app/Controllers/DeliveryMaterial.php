<?php

namespace App\Controllers;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Models\DeliveryMaterialModel;
use App\Models\DeliveryMaterialDetailModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\Transactions;
use App\Models\TransactionDetail;
use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\SecondProductModel;
use App\Models\UnitConversionModel;
use App\Models\UnitModel;
use App\Models\SubconModel;
use App\Support\ServiceFactory;

class DeliveryMaterial extends BaseController
{
    protected $deliveryMaterialModel;
    protected $deliveryMaterialDetailModel;
    protected $materialOrderDetailModel;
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
        $this->deliveryMaterialModel       = new DeliveryMaterialModel();
        $this->deliveryMaterialDetailModel = new DeliveryMaterialDetailModel();
        $this->materialOrderDetailModel    = new MaterialOrderDetailModel();
        $this->transactionModel            = new Transactions();
        $this->transactionDetailModel      = new TransactionDetail();
        $this->mainProductModel            = new MainProductModel();
        $this->mainProductDetailModel      = new MainProductDetailModel();
        $this->secondProductModel          = new SecondProductModel();
        $this->unitConversionModel         = new UnitConversionModel();
        $this->unitModel                   = new UnitModel();
        $this->subconModel                 = new SubconModel();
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

    /**
     * Tentukan unit_id yang user pakai saat input delivery qty.
     * - Baris clone: target_unit_id eksplisit.
     * - Baris asli: unit2 di material_order_details (jika ada qty), kalau tidak unit1, fallback warehouse.
     */
    private function getDeliveryDisplayUnitId(array $detail, int $transactionId, int $warehouseUnitId): int
    {
        if (!empty($detail['is_clone']) && !empty($detail['target_unit_id'])) {
            return (int) $detail['target_unit_id'];
        }

        $materialDetailId = (int) ($detail['original_product_id'] ?? 0);
        if ($materialDetailId <= 0) {
            return $warehouseUnitId;
        }

        $db = \Config\Database::connect();
        $row = $db->table('material_order_details')
            ->select('material_order_details.unit1, material_order_details.unit2,
                      material_order_details.quantity_ordered2')
            ->join('material_orders', 'material_orders.id = material_order_details.material_order_id')
            ->where('material_orders.purchase_order_id', $transactionId)
            ->where('material_order_details.material_id', $materialDetailId)
            ->get()->getFirstRow('array');

        if (!$row) {
            return $warehouseUnitId;
        }

        $displayName = (!empty($row['unit2']) && (float) $row['quantity_ordered2'] > 0)
            ? $row['unit2']
            : ($row['unit1'] ?? '');

        if ($displayName === '') {
            return $warehouseUnitId;
        }

        $unitRow = $this->unitModel->where('name', $displayName)->first();
        return $unitRow ? (int) $unitRow['id'] : $warehouseUnitId;
    }

    /**
     * Konversi qty (dari display/clone unit) ke unit warehouse (main_products.unit_id)
     * menggunakan unit_conversions — agnostik terhadap apakah order pakai unit1 = warehouse atau bukan.
     */
    private function deliveryQtyToWarehouse(array $detail, int $transactionId, int $warehouseUnitId): float
    {
        $qty = (float) $detail['qty'];
        $displayUnitId = $this->getDeliveryDisplayUnitId($detail, $transactionId, $warehouseUnitId);
        return (float) $this->convertByUnitIds($displayUnitId, $warehouseUnitId, $qty);
    }

    /**
     * Ambil main_product_id dari main_product_details.id manapun.
     */
    private function getMainProductIdFromDetail(int $mainProductDetailId): ?int
    {
        $row = $this->mainProductDetailModel->find($mainProductDetailId);
        return $row ? (int) $row['main_product_id'] : null;
    }

    /**
     * Sisa qty (dalam DISPLAY unit) yang masih boleh dikirim untuk (transaksi, material).
     * Logika sama dengan Transactions::getWithDetailDelivery: ordered − delivered,
     * di mana delivered = pending(qty, display) + confirm(qty_received, base → display).
     * $excludeDeliveryId mengabaikan detail milik delivery tertentu (dipakai saat update).
     */
    private function getRemainingDeliveryQty(int $transactionId, int $materialId, ?int $excludeDeliveryId = null): float
    {
        $db = \Config\Database::connect();

        // Total order untuk material ini pada PO (bisa >1 baris untuk FG berbeda)
        $orderRows = $db->table('material_order_details')
            ->select('material_order_details.quantity_ordered, material_order_details.quantity_ordered2')
            ->join('material_orders', 'material_orders.id = material_order_details.material_order_id')
            ->where('material_orders.purchase_order_id', $transactionId)
            ->where('material_order_details.material_id', $materialId)
            ->get()->getResultArray();

        if (empty($orderRows)) {
            // Material tidak pernah di-order di transaksi ini → tidak boleh dikirim sama sekali
            return 0.0;
        }

        $orderedBase    = 0.0;
        $orderedDisplay = 0.0;
        foreach ($orderRows as $r) {
            $orderedBase    += (float) $r['quantity_ordered'];
            $orderedDisplay += (float) $r['quantity_ordered2'];
        }

        // Rasio display→base; 1.0 jika order tidak pakai unit2
        $dispToBase       = ($orderedDisplay > 0 && $orderedBase > 0) ? ($orderedBase / $orderedDisplay) : 1.0;
        $orderedInDisplay = $orderedDisplay > 0 ? $orderedDisplay : $orderedBase;

        $builder = $db->table('delivery_material_details dmd')
            ->select('dmd.qty, dmd.qty_received, dm.status')
            ->join('delivery_materials dm', 'dm.id = dmd.delivery_material_id')
            ->where('dmd.material_id', $materialId)
            ->where('dmd.transaction_id', $transactionId)
            ->whereIn('dm.status', ['pending', 'confirm']);
        if ($excludeDeliveryId !== null) {
            $builder->where('dmd.delivery_material_id !=', $excludeDeliveryId);
        }

        $deliveredDisplay = 0.0;
        foreach ($builder->get()->getResultArray() as $g) {
            $deliveredDisplay += (($g['status'] ?? '') === 'confirm')
                ? ((float) ($g['qty_received'] ?? 0)) / $dispToBase
                : (float) ($g['qty'] ?? 0);
        }

        return max($orderedInDisplay - $deliveredDisplay, 0.0);
    }

    /**
     * Ambil (atau buat) row main_product_details untuk pasangan (main_product_id, subcon_id).
     * Pakai direct DB query agar tidak terpengaruh state builder Model.
     */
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
        \App\Enums\StockCondition $condition = \App\Enums\StockCondition::GOOD,
    ): void {
        if ($delta == 0.0) {
            return;
        }

        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $detailId,
            type: $type,
            baseQty: $delta,
            documentType: 'delivery_material',
            documentId: $documentId,
            documentCode: $documentCode,
            documentItemId: $documentItemId,
            note: $note,
            actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            condition: $condition,
        );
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
                ->with('errors', \Config\Services::validation()->getErrors())
                ->with('error', 'Validation failed');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $details = json_decode($this->request->getPost('details'), true);
            if (empty($details)) {
                throw new \Exception('Details tidak boleh kosong');
            }

            // Kumpulkan unique transaction IDs dari detail rows
            $txIds = array_values(array_unique(array_filter(
                array_map(fn($d) => isset($d['transaction_id']) ? (int) $d['transaction_id'] : 0, $details),
                fn($id) => $id > 0
            )));

            if (empty($txIds)) {
                throw new \Exception('Minimal satu transaksi harus dipilih');
            }

            // Header transaction_id: single jika hanya 1 transaksi, NULL jika multi
            $headerTxId = count($txIds) === 1 ? $txIds[0] : null;

            $deliveryId = $this->deliveryMaterialModel->insert([
                'date'           => $this->request->getPost('date'),
                'transaction_id' => $headerTxId,
                'status'         => 'pending',
            ]);

            if (!$deliveryId) {
                throw new \Exception('Failed to create delivery material: ' . json_encode($this->deliveryMaterialModel->errors()));
            }

            foreach ($details as $detail) {
                if ((float) $detail['qty'] < 0) {
                    throw new \Exception('Qty tidak boleh minus.');
                }
                if ((float) $detail['qty'] <= 0) {
                    continue;
                }

                $penjahitDetailId = (int) $detail['original_product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris BOM material (id=$penjahitDetailId) tidak ditemukan");
                }

                $detailTxId = !empty($detail['transaction_id']) ? (int) $detail['transaction_id'] : null;

                // Validasi over-delivery: qty kirim tidak boleh melebihi sisa order.
                // Detail delivery ini yang sudah ter-insert di iterasi sebelumnya ikut terhitung
                // (status pending) sehingga duplikat baris material yang sama juga tertangkap.
                if ($detailTxId !== null) {
                    $remaining = $this->getRemainingDeliveryQty($detailTxId, $penjahitDetailId);
                    if ((float) $detail['qty'] > $remaining + 1e-6) {
                        $productRow  = $this->mainProductModel->find((int) $penjahitRow['main_product_id']);
                        $productName = $productRow['name'] ?? ('material id=' . $penjahitDetailId);
                        throw new \Exception(
                            "Qty kirim ({$detail['qty']}) melebihi sisa order (" . round($remaining, 3) . ") untuk material '$productName'."
                        );
                    }
                }

                // Simpan qty dalam display unit (IRC unit, mis. kg) — tidak konversi ke base
                $this->deliveryMaterialDetailModel->insert([
                    'delivery_material_id' => $deliveryId,
                    'material_id'          => $penjahitDetailId,
                    'transaction_id'       => $detailTxId,
                    'qty'                  => (float) $detail['qty'],
                    'qty_received'         => 0,
                    'price'                => 0,
                    'price_service'        => 0,
                ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to create delivery material');
            }

            try {
                \App\Support\ServiceFactory::deliveryMaterialSjPdfService()->saveToFile((int) $deliveryId);
            } catch (\Throwable $e) {
                log_message('warning', '[DeliveryMaterial::create] PDF SJ: ' . $e->getMessage());
            }

            addLogHistory(session()->get('user_id'), 'CREATE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material created successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryMaterial::create] ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', $this->friendlyError($e, 'DeliveryMaterial::create', 'Surat jalan material gagal disimpan. Periksa kembali isian qty dan satuannya.'));
        }
    }

    public function update($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('delivery_material', $id, 'dashboard.deliverymaterials')) {
            return $denied;
        }
        $delivery = $this->deliveryMaterialModel->find($id);

        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery material not found');
        }

        if ($delivery['status'] === 'confirm') {
            return redirect()->back()->with('error', 'Cannot update confirmed delivery material');
        }

        $validation = \Config\Services::validation();
        $rules = [
            'date'    => 'required|valid_date',
            'details' => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors())
                ->with('error', 'Validation failed');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->deliveryMaterialDetailModel->deleteByDeliveryId($id);

            // Step 2: Update header
            $this->deliveryMaterialModel->update($id, [
                'date' => $this->request->getPost('date'),
            ]);

            $details = json_decode($this->request->getPost('details'), true);
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            foreach ($details as $detail) {
                if ((float) $detail['qty'] < 0) {
                    throw new \Exception('Qty tidak boleh minus.');
                }
                if ((float) $detail['qty'] <= 0) {
                    continue;
                }

                $penjahitDetailId = (int) $detail['original_product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris BOM material (id=$penjahitDetailId) tidak ditemukan");
                }
                $detailTxId = !empty($detail['transaction_id']) ? (int) $detail['transaction_id'] : null;

                // Validasi over-delivery (detail lama delivery ini sudah dihapus di atas,
                // jadi tidak ikut terhitung; baris baru yang sudah ter-insert ikut terhitung)
                if ($detailTxId !== null) {
                    $remaining = $this->getRemainingDeliveryQty($detailTxId, $penjahitDetailId);
                    if ((float) $detail['qty'] > $remaining + 1e-6) {
                        $productRow  = $this->mainProductModel->find((int) $penjahitRow['main_product_id']);
                        $productName = $productRow['name'] ?? ('material id=' . $penjahitDetailId);
                        throw new \Exception(
                            "Qty kirim ({$detail['qty']}) melebihi sisa order (" . round($remaining, 3) . ") untuk material '$productName'."
                        );
                    }
                }

                $this->deliveryMaterialDetailModel->insert([
                    'delivery_material_id' => $id,
                    'material_id'          => $penjahitDetailId,
                    'transaction_id'       => $detailTxId,
                    'qty'                  => (float) $detail['qty'],
                    'qty_received'         => 0,
                    'price'                => 0,
                    'price_service'        => 0,
                ]);
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to update delivery material');
            }

            // Regenerate PDF SJ agar tidak basi setelah detail berubah (pola sama dengan create)
            try {
                \App\Support\ServiceFactory::deliveryMaterialSjPdfService()->saveToFile((int) $id);
            } catch (\Throwable $e) {
                log_message('warning', '[DeliveryMaterial::update] PDF SJ: ' . $e->getMessage());
            }

            addLogHistory(session()->get('user_id'), 'UPDATE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material updated successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryMaterial::update] ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', $this->friendlyError($e, 'DeliveryMaterial::update', 'Surat jalan material gagal diperbarui. Periksa kembali isian qty dan satuannya.'));
        }
    }

    public function delete($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('delivery_material', $id, 'dashboard.deliverymaterials')) {
            return $denied;
        }
        $delivery = $this->deliveryMaterialModel->find($id);

        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery material not found');
        }

        if ($delivery['status'] === 'confirm') {
            return redirect()->back()->with('error', 'Cannot delete confirmed delivery material');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->deliveryMaterialDetailModel->deleteByDeliveryId($id);
            $this->deliveryMaterialModel->delete($id);

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to delete delivery material');
            }

            // Hapus berkas PDF agar tidak jadi orphan setelah delivery dihapus.
            // `locate()` mencari di akar penyimpanan sekarang DAN di akar lama,
            // supaya berkas yang terbit sebelum port 34 ikut terangkat.
            $storage = config('DocumentStorage');
            foreach ([
                'files/delivery_material_sj/delivery_material_sj_' . $id . '.pdf',
                'files/delivery_material_po_gr/delivery_material_po_gr_' . $id . '.pdf',
            ] as $relative) {
                if (($pdfPath = $storage->locate($relative)) !== null) {
                    @unlink($pdfPath);
                }
            }

            addLogHistory(session()->get('user_id'), 'DELETE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material deleted successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', $this->friendlyError($e, 'DeliveryMaterial::delete', 'Surat jalan material gagal dihapus.'));
        }
    }

    public function updateStatus($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('delivery_material', $id, 'dashboard.deliverymaterials')) {
            return $denied;
        }
        $delivery = $this->deliveryMaterialModel->find($id);

        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery material not found');
        }
        if ($delivery['status'] === 'confirm') {
            return redirect()->back()->with('error', 'Cannot approve confirmed delivery material');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // §72, §102: pemeriksaan di atas ramah, tetapi bukan penjaga —
            // ia dibaca sebelum transaksi dibuka, jadi dua permintaan
            // bersamaan sama-sama melewatinya. Yang menjaga adalah perebutan
            // di bawah ini: tepat satu yang berhasil mengubah statusnya, dan
            // pekerjaan si kalah ikut dibatalkan bersama transaksinya.
            //
            // Direbut LEBIH DULU, sebelum satu pun mutasi stok diposting.
            ServiceFactory::documentFinalityService()->claimFinal(
                type: DocumentType::DELIVERY_MATERIAL,
                id: (int) $id,
                finalState: 'confirm',
            );

            $materials = json_decode($this->request->getPost('details'), true);
            if (!is_array($materials)) {
                $materials = [];
            }

            // Map qty_received dari form, keyed by detail id
            $postedQty     = [];
            $acceptedMap   = [];
            $rejectNoteMap = [];

            foreach ($materials as $value) {
                if (! isset($value['id'])) {
                    continue;
                }

                $detailKey             = (int) $value['id'];
                $postedQty[$detailKey] = (float) ($value['qty_received'] ?? 0);

                // §57: kolom terpisah bila form sudah mengirimkannya. Selama
                // belum, seluruh yang diterima dianggap diterima baik —
                // perilaku yang berlaku selama ini.
                if (isset($value['qty_accepted']) && $value['qty_accepted'] !== '') {
                    $acceptedMap[$detailKey] = (float) $value['qty_accepted'];
                }

                if (! empty($value['reject_note'])) {
                    $rejectNoteMap[$detailKey] = (string) $value['reject_note'];
                }
            }

            // Iterate dari DB (bukan dari POST) agar SEMUA baris delivery terproses —
            // baris yang tidak dikirim client = data konfirmasi tidak lengkap → tolak.
            $detailRows = $this->deliveryMaterialDetailModel
                ->where('delivery_material_id', $id)
                ->findAll();
            if (empty($detailRows)) {
                throw new \Exception('Delivery tidak memiliki detail material');
            }

            // Subcon penerima ditentukan PER BARIS dari transaction_id-nya
            // (delivery multi-transaksi bisa mencakup subcon berbeda).
            $txSubconMap = [];
            $resolveSubconId = function (int $txId) use (&$txSubconMap): ?int {
                if ($txId <= 0) {
                    return null;
                }
                if (!array_key_exists($txId, $txSubconMap)) {
                    $txRow = $this->transactionModel->find($txId);
                    $txSubconMap[$txId] = $txRow ? (int) $txRow['subcon_id'] : null;
                }
                return $txSubconMap[$txId];
            };

            // Fallback untuk baris tanpa transaction_id: subcon valid pertama
            $fallbackSubconId = null;
            foreach ($detailRows as $detailRow) {
                $sid = $resolveSubconId((int) ($detailRow['transaction_id'] ?? 0));
                if ($sid !== null) {
                    $fallbackSubconId = $sid;
                    break;
                }
            }
            if ($fallbackSubconId === null) {
                throw new \Exception('Tidak dapat menentukan subcon penerima material');
            }

            // Subcon MAIN (IRC) — stok gudang berkurang sebesar qty yang diterima penjahit
            $mainSubcon   = $this->subconModel->getMain();
            $mainSubconId = $mainSubcon ? (int) $mainSubcon['id'] : 0;

            // Status sudah disetel oleh `claimFinal()` di awal transaksi ini.

            $uniqueTxIds = [];

            foreach ($detailRows as $detail) {
                if (!array_key_exists((int) $detail['id'], $postedQty)) {
                    throw new \Exception('Data konfirmasi tidak lengkap: detail id=' . $detail['id'] . ' tidak ada di form');
                }

                $detailTxId       = (int) ($detail['transaction_id'] ?? 0);
                $penjahitSubconId = $resolveSubconId($detailTxId) ?? $fallbackSubconId;
                $penjahitDetailId = (int) $detail['material_id'];
                $penjahitRow      = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris BOM material (id=$penjahitDetailId) tidak ditemukan");
                }
                $mainProductId   = (int) $penjahitRow['main_product_id'];
                $product         = $this->mainProductModel->find($mainProductId);
                $warehouseUnitId = (int) $product['unit_id'];

                // qty di DB dalam display unit (IRC unit, mis. kg)
                $qtyDeliveredDisplay = (float) $detail['qty'];

                // Dapatkan display unit ID untuk konversi qty_received
                $displayUnitId = $this->getDeliveryDisplayUnitId(
                    ['original_product_id' => $penjahitDetailId],
                    $detailTxId,
                    $warehouseUnitId
                );

                // qty_received dari form dalam display unit — validasi, lalu konversi ke base unit
                $qtyReceivedDisplay = $postedQty[(int) $detail['id']];

                if ($qtyReceivedDisplay < 0) {
                    throw new \Exception(
                        "Qty diterima tidak boleh minus untuk material '{$product['name']}'."
                    );
                }

                if ($qtyReceivedDisplay > $qtyDeliveredDisplay + 1e-9) {
                    throw new \Exception(
                        "Qty diterima ($qtyReceivedDisplay) tidak boleh lebih besar dari qty delivery ($qtyDeliveredDisplay) untuk material '{$product['name']}'."
                    );
                }

                $qtyReceivedBase = (float) $this->convertByUnitIds(
                    $displayUnitId,
                    $warehouseUnitId,
                    $qtyReceivedDisplay
                );

                // §10, §25: qty kirim ikut disimpan dalam satuan dasar, supaya
                // selisih kirim-terima dapat dihitung antar besaran yang sebanding.
                // Sebelumnya `qty` (satuan tampilan) dan `qty_received` (satuan
                // dasar) tersimpan dalam satuan berbeda, sehingga selisihnya
                // tidak pernah dapat dihitung sama sekali.
                $qtyDeliveredBase = (float) $this->convertByUnitIds(
                    $displayUnitId,
                    $warehouseUnitId,
                    $qtyDeliveredDisplay
                );

                // §57, §58: yang diterima fisik boleh terbagi menjadi yang
                // BAIK dan yang cacat. Selama layar belum mengirimkan kolomnya,
                // seluruhnya dianggap baik — perilaku yang berlaku selama ini,
                // dan itu pula yang di-backfill ke baris lama.
                $qtyAcceptedBase = isset($acceptedMap[(int) $detail['id']])
                    ? (float) $this->convertByUnitIds(
                        $displayUnitId,
                        $warehouseUnitId,
                        $acceptedMap[(int) $detail['id']],
                    )
                    : $qtyReceivedBase;

                if ($qtyAcceptedBase > $qtyReceivedBase + 1e-9) {
                    // §102: barang tidak dapat bertambah di dalam pemeriksaan.
                    throw new \Exception(
                        "Qty diterima baik ($qtyAcceptedBase) tidak boleh lebih besar dari qty diterima "
                        . "($qtyReceivedBase) untuk material '{$product['name']}'."
                    );
                }

                $qtyRejectedBase = $qtyReceivedBase - $qtyAcceptedBase;

                $this->deliveryMaterialDetailModel->update($detail['id'], [
                    'qty_received' => $qtyReceivedBase,
                    'qty_accepted' => $qtyAcceptedBase,
                    'qty_rejected' => $qtyRejectedBase,
                    'reject_note'  => $rejectNoteMap[(int) $detail['id']] ?? null,
                    'qty_base'     => $qtyDeliveredBase,
                    'unit_id'      => $displayUnitId,
                    'base_unit_id' => $warehouseUnitId,
                ]);

                // Mutasi stok (base unit): gudang IRC berkurang, penjahit bertambah.
                // Skip keduanya bila penerima = subcon main (net 0, hindari mutasi row yang sama).
                if ($qtyReceivedBase > 0 && $penjahitSubconId !== $mainSubconId) {
                    // §37: stok penerima bertambah sebesar QTY DITERIMA, bukan qty dikirim.
                    //
                    // Dibagi menurut keadaannya: yang baik menjadi stok siap
                    // pakai, yang cacat masuk KARANTINA. Menggabungkan keduanya
                    // membuat material cacat dikeluarkan ke produksi, dan
                    // cacatnya baru ketahuan saat barang jadi ditolak (§22).
                    $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                    $this->postStockMovement(
                        detailId: (int) $penjahitStock['id'],
                        delta: $qtyAcceptedBase,
                        type: InventoryMovementType::MATERIAL_RECEIPT,
                        documentId: $id,
                        documentItemId: (int) $detail['id'],
                    );

                    if ($qtyRejectedBase > 1e-9) {
                        // §58: diterima fisik, tetapi tidak layak pakai. Ia ada
                        // di gudang subcon — jadi harus punya saldo — tetapi
                        // bukan pada stok yang siap dipakai.
                        $this->postStockMovement(
                            detailId: (int) $penjahitStock['id'],
                            delta: $qtyRejectedBase,
                            type: InventoryMovementType::MATERIAL_RECEIPT,
                            documentId: $id,
                            documentItemId: (int) $detail['id'],
                            note: 'Diterima fisik namun tidak sesuai standar — ditahan di karantina (§58).',
                            condition: \App\Enums\StockCondition::QUARANTINE,
                        );
                    }

                    if ($mainSubconId > 0) {
                        $ircStock = $this->getOrCreateSubconStockRow($mainProductId, $mainSubconId);
                        $this->postStockMovement(
                            detailId: (int) $ircStock['id'],
                            delta: -$qtyReceivedBase,
                            type: InventoryMovementType::MATERIAL_DELIVERY_OUT,
                            documentId: $id,
                            documentItemId: (int) $detail['id'],
                        );
                    }
                }

                // Release reservasi stok
                if ($detailTxId > 0 && $qtyReceivedBase > 0) {
                    ServiceFactory::stockReservationRepository()->releaseByMaterial(
                        transactionId: $detailTxId,
                        materialId: $penjahitDetailId,
                        maxQty: $qtyReceivedBase,
                        reason: 'delivery_confirm',
                    );
                }

                // Update material_order_details.quantity_received — distribusikan qty ke
                // baris-baris order secara berurutan (fill-up) agar agregat received naik
                // persis sebesar qty diterima, bukan dikalikan jumlah baris (material yang
                // sama bisa punya >1 baris order untuk FG berbeda).
                if ($detailTxId > 0 && $qtyReceivedBase > 0) {
                    $modRows = $db->table('material_order_details mo_det')
                        ->select('mo_det.id, mo_det.quantity_needed, mo_det.quantity_received')
                        ->join('material_orders mo', 'mo.id = mo_det.material_order_id')
                        ->where('mo.purchase_order_id', $detailTxId)
                        ->where('mo_det.material_id', $penjahitDetailId)
                        ->orderBy('mo_det.id', 'ASC')
                        ->get()->getResultArray();

                    $sisaQty = $qtyReceivedBase;
                    foreach ($modRows as $modRow) {
                        if ($sisaQty <= 0) {
                            break;
                        }
                        $rowRemaining = max((float) $modRow['quantity_needed'] - (float) $modRow['quantity_received'], 0.0);
                        $take = min($rowRemaining, $sisaQty);
                        if ($take <= 0) {
                            continue;
                        }
                        $this->materialOrderDetailModel->updateReceived((int) $modRow['id'], $take);
                        $sisaQty -= $take;
                    }
                }

                if ($detailTxId > 0) {
                    $uniqueTxIds[$detailTxId] = true;
                }
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to approve delivery material');
            }

            // Generate PDF PO Material untuk tiap transaksi unik (idempotent)
            foreach (array_keys($uniqueTxIds) as $txId) {
                try {
                    \App\Support\ServiceFactory::poMaterialPdfService()->saveToFile($txId);
                } catch (\Throwable $e) {
                    log_message('warning', '[DeliveryMaterial::updateStatus] PDF PO Material txId=' . $txId . ': ' . $e->getMessage());
                }
            }

            try {
                \App\Support\ServiceFactory::deliveryMaterialPoGrPdfService()->saveToFile((int) $id);
            } catch (\Throwable $e) {
                log_message('warning', '[DeliveryMaterial::updateStatus] PDF PO GR: ' . $e->getMessage());
            }

            addLogHistory(session()->get('user_id'), 'APPROVE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material approved successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryMaterial::updateStatus] ' . $e->getMessage());
            return redirect()->back()->with('error', $this->friendlyError($e, 'DeliveryMaterial::updateStatus', 'Penerimaan material gagal dikonfirmasi. Periksa kembali qty diterima dan kondisinya.'));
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

        try {
            $transaction = $this->transactionModel->getWithDetailDelivery($transactionId);

            if (!$transaction) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transaction not found',
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $transaction,
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $this->friendlyError($e, 'DeliveryMaterial::ajax', 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.'),
            ]);
        }
    }

    public function getMultiTransactionDetails()
    {
        $transactionIds = $this->request->getGet('transaction_ids');

        if (empty($transactionIds) || !is_array($transactionIds)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Transaction IDs diperlukan',
            ]);
        }

        try {
            $results = [];
            foreach ($transactionIds as $txId) {
                $txId = (int) $txId;
                if ($txId <= 0) continue;
                $transaction = $this->transactionModel->getWithDetailDelivery($txId);
                if ($transaction) {
                    $results[] = $transaction;
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $results,
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $this->friendlyError($e, 'DeliveryMaterial::ajax', 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.'),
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

        try {
            $delivery = $this->deliveryMaterialModel->getWithDetails($deliveryId);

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
                'message' => $this->friendlyError($e, 'DeliveryMaterial::ajax', 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.'),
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
                'message' => $this->friendlyError($e, 'DeliveryMaterial::ajax', 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.'),
            ]);
        }
    }
}
