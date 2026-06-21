<?php

namespace App\Controllers;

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
     * Konversi qty antar dua unit_id menggunakan tabel unit_conversions.
     * Jika sama → kembalikan apa adanya.
     */
    private function convertByUnitIds($fromUnitId, $toUnitId, $quantity)
    {
        if ((int)$fromUnitId === (int)$toUnitId) {
            return (float) $quantity;
        }

        $conv = $this->unitConversionModel
            ->where('unit_id', $fromUnitId)
            ->where('unit_id2', $toUnitId)
            ->first();
        if ($conv) {
            return $quantity * ((float)$conv['ratio2'] / (float)$conv['ratio']);
        }

        $conv = $this->unitConversionModel
            ->where('unit_id', $toUnitId)
            ->where('unit_id2', $fromUnitId)
            ->first();
        if ($conv) {
            return $quantity * ((float)$conv['ratio'] / (float)$conv['ratio2']);
        }

        throw new \Exception("Konversi unit tidak ditemukan ($fromUnitId → $toUnitId)");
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
     * Adjust quantity main_product_details (delta bisa positif/negatif). Tidak boleh negatif.
     */
    private function adjustStock(int $detailId, float $delta): void
    {
        $db = \Config\Database::connect();
        $row = $db->table('main_product_details')->where('id', $detailId)->get()->getRowArray();
        if (!$row) {
            throw new \Exception("Stok subcon (id=$detailId) tidak ditemukan");
        }
        $newQty = (float) $row['quantity'] + $delta;
        if ($newQty < 0) {
            $newQty = 0;
        }
        $db->table('main_product_details')
            ->where('id', $detailId)
            ->update([
                'quantity'   => $newQty,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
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
                if ((float) $detail['qty'] <= 0) {
                    continue;
                }

                $penjahitDetailId = (int) $detail['original_product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris BOM material (id=$penjahitDetailId) tidak ditemukan");
                }

                $detailTxId = !empty($detail['transaction_id']) ? (int) $detail['transaction_id'] : null;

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
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function update($id)
    {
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
            $transactionId = (int) $delivery['transaction_id'];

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
                if ((float) $detail['qty'] <= 0) {
                    continue;
                }

                $penjahitDetailId = (int) $detail['original_product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris BOM material (id=$penjahitDetailId) tidak ditemukan");
                }
                $mainProductId   = (int) $penjahitRow['main_product_id'];
                $product         = $this->mainProductModel->find($mainProductId);
                $warehouseUnitId = (int) $product['unit_id'];
                $qtyBase = $this->deliveryQtyToWarehouse($detail, $transactionId, $warehouseUnitId);

                $this->deliveryMaterialDetailModel->insert([
                    'delivery_material_id' => $id,
                    'material_id'          => $penjahitDetailId,
                    'qty'                  => $qtyBase,
                    'qty_received'         => 0,
                    'price'                => 0,
                    'price_service'        => 0,
                ]);
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to update delivery material');
            }

            addLogHistory(session()->get('user_id'), 'UPDATE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material updated successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryMaterial::update] ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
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

            addLogHistory(session()->get('user_id'), 'DELETE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material deleted successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function updateStatus($id)
    {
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
            $materials = json_decode($this->request->getPost('details'), true);
            if (!is_array($materials)) {
                $materials = [];
            }

            // Tentukan penjahitSubconId dari transaction_id di detail row pertama yang valid
            $penjahitSubconId = null;
            foreach ($materials as $value) {
                $detail = $this->deliveryMaterialDetailModel->find($value['id']);
                if (!$detail) continue;
                $detailTxId = (int) ($detail['transaction_id'] ?? 0);
                if ($detailTxId > 0) {
                    $txRow = $this->transactionModel->find($detailTxId);
                    if ($txRow) {
                        $penjahitSubconId = (int) $txRow['subcon_id'];
                        break;
                    }
                }
            }

            if ($penjahitSubconId === null) {
                throw new \Exception('Tidak dapat menentukan subcon penerima material');
            }

            $this->deliveryMaterialModel->update($id, ['status' => 'confirm']);

            $uniqueTxIds = [];

            foreach ($materials as $value) {
                $detail = $this->deliveryMaterialDetailModel->find($value['id']);
                if (!$detail) {
                    continue;
                }

                $detailTxId       = (int) ($detail['transaction_id'] ?? 0);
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
                $qtyReceivedDisplay = (float) $value['qty_received'];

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

                // Simpan qty_received dalam base unit (mis. gram)
                $this->deliveryMaterialDetailModel->update($detail['id'], [
                    'qty_received' => $qtyReceivedBase,
                ]);

                // Tambah stok penjahit (base unit)
                $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                $this->adjustStock((int) $penjahitStock['id'], $qtyReceivedBase);

                // Release reservasi stok
                if ($detailTxId > 0 && $qtyReceivedBase > 0) {
                    ServiceFactory::stockReservationRepository()->releaseByMaterial(
                        transactionId: $detailTxId,
                        materialId: $penjahitDetailId,
                        maxQty: $qtyReceivedBase,
                        reason: 'delivery_confirm',
                    );
                }

                // Update material_order_details.quantity_received
                if ($detailTxId > 0 && $qtyReceivedBase > 0) {
                    $modRow = $db->table('material_order_details mod')
                        ->select('mod.id')
                        ->join('material_orders mo', 'mo.id = mod.material_order_id')
                        ->where('mo.purchase_order_id', $detailTxId)
                        ->where('mod.material_id', $penjahitDetailId)
                        ->get()->getFirstRow('array');
                    if ($modRow) {
                        $this->materialOrderDetailModel->updateReceived((int) $modRow['id'], $qtyReceivedBase);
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
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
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
                'message' => 'Error: ' . $e->getMessage(),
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
                'message' => 'Error: ' . $e->getMessage(),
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
                'message' => 'Error: ' . $e->getMessage(),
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
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }
}
