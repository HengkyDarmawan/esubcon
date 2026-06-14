<?php

namespace App\Controllers;

use App\Models\DeliveryMaterialModel;
use App\Models\DeliveryMaterialDetailModel;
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
        $this->deliveryMaterialModel = new DeliveryMaterialModel();
        $this->deliveryMaterialDetailModel = new DeliveryMaterialDetailModel();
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
        $validation = \Config\Services::validation();

        $rules = [
            'date'           => 'required|valid_date',
            'transaction_id' => 'required|integer',
            'details'        => 'required',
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
            $transactionId = (int) $this->request->getPost('transaction_id');

            $transaction = $this->transactionModel->find($transactionId);
            if (!$transaction) {
                throw new \Exception('Transaction not found');
            }

            $mainSubcon = $this->subconModel->where('main', 1)->first();
            if (!$mainSubcon) {
                throw new \Exception('Subcon utama (PT IRC) belum diset (subcons.main = 1).');
            }

            $details = json_decode($this->request->getPost('details'), true);
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            $deliveryId = $this->deliveryMaterialModel->insert([
                'date'           => $this->request->getPost('date'),
                'transaction_id' => $transactionId,
                'status'         => 'pending',
            ]);

            if (!$deliveryId) {
                throw new \Exception('Failed to create delivery material');
            }

            // Akumulasi pengurangan stok per main_product_id untuk validasi & update efisien.
            $deductPerMainProduct = [];
            $displayUnitPerMainProduct = []; // main_product_id => display_unit_id (utk pesan error)
            $warehouseUnitPerMainProduct = []; // main_product_id => warehouse_unit_id

            foreach ($details as $detail) {
                if ((float) $detail['qty'] <= 0) {
                    continue;
                }

                $penjahitDetailId = (int) $detail['original_product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris BOM material (id=$penjahitDetailId) tidak ditemukan");
                }

                $mainProductId = (int) $penjahitRow['main_product_id'];
                $product = $this->mainProductModel->find($mainProductId);
                if (!$product) {
                    throw new \Exception("Material (main_product_id=$mainProductId) tidak ditemukan");
                }

                $warehouseUnitId = (int) $product['unit_id'];
                $qtyBase = $this->deliveryQtyToWarehouse($detail, $transactionId, $warehouseUnitId);

                if (!isset($deductPerMainProduct[$mainProductId])) {
                    $deductPerMainProduct[$mainProductId] = 0.0;
                }
                $deductPerMainProduct[$mainProductId] += $qtyBase;
                $displayUnitPerMainProduct[$mainProductId] = $this->getDeliveryDisplayUnitId(
                    $detail, $transactionId, $warehouseUnitId
                );
                $warehouseUnitPerMainProduct[$mainProductId] = $warehouseUnitId;

                $this->deliveryMaterialDetailModel->insert([
                    'delivery_material_id' => $deliveryId,
                    'material_id'          => $penjahitDetailId,
                    'qty'                  => $qtyBase,
                    'qty_received'         => 0,
                    'price'                => 0,
                    'price_service'        => 0,
                ]);
            }

            // Validasi & kurangi stok subcon MAIN (PT IRC) per main_product.
            // Pakai direct DB query untuk hindari state where()/builder pada Model
            // yang bisa nyangkut antar iterasi loop (penyebab silent no-op pada iterasi ke-2+).
            foreach ($deductPerMainProduct as $mainProductId => $qtyBase) {
                if ($qtyBase <= 0) {
                    continue;
                }

                $mainRow = $db->table('main_product_details')
                    ->where('main_product_id', $mainProductId)
                    ->where('subcon_id', $mainSubcon['id'])
                    ->get()
                    ->getRowArray();

                $product         = $this->mainProductModel->find($mainProductId);
                $warehouseUnitId = $warehouseUnitPerMainProduct[$mainProductId];
                $displayUnitId   = $displayUnitPerMainProduct[$mainProductId];

                if (!$mainRow) {
                    throw new \Exception("Stok subcon utama untuk material '{$product['name']}' tidak tersedia.");
                }

                if ((float) $mainRow['quantity'] < $qtyBase) {
                    $availDisplay  = $this->convertByUnitIds($warehouseUnitId, $displayUnitId, (float) $mainRow['quantity']);
                    $neededDisplay = $this->convertByUnitIds($warehouseUnitId, $displayUnitId, $qtyBase);
                    $unitRow       = $this->unitModel->find($displayUnitId);
                    $unitName      = $unitRow['name'] ?? '';
                    throw new \Exception(
                        "Stok subcon utama tidak cukup untuk material '{$product['name']}'. "
                        . "Tersedia: " . number_format($availDisplay, 3) . " $unitName, "
                        . "dibutuhkan: " . number_format($neededDisplay, 3) . " $unitName."
                    );
                }

                $newQty = (float) $mainRow['quantity'] - $qtyBase;
                $db->table('main_product_details')
                    ->where('id', (int) $mainRow['id'])
                    ->update([
                        'quantity'   => $newQty,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to create delivery material');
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

            $mainSubcon = $this->subconModel->where('main', 1)->first();
            if (!$mainSubcon) {
                throw new \Exception('Subcon utama (PT IRC) belum diset.');
            }

            // Step 1: Restore stok lama ke subcon MAIN.
            $oldDetails = $this->deliveryMaterialDetailModel
                ->where('delivery_material_id', $id)
                ->findAll();

            foreach ($oldDetails as $oldDetail) {
                $penjahitRow = $this->mainProductDetailModel->find($oldDetail['material_id']);
                if (!$penjahitRow) {
                    continue;
                }
                $mainProductId = (int) $penjahitRow['main_product_id'];
                $mainRow = $this->getOrCreateSubconStockRow($mainProductId, (int) $mainSubcon['id']);
                $this->adjustStock((int) $mainRow['id'], (float) $oldDetail['qty']);
            }

            $this->deliveryMaterialDetailModel->deleteByDeliveryId($id);

            // Step 2: Update header
            $this->deliveryMaterialModel->update($id, [
                'date' => $this->request->getPost('date'),
            ]);

            $details = json_decode($this->request->getPost('details'), true);
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            $deductPerMainProduct = [];
            $displayUnitPerMainProduct = [];
            $warehouseUnitPerMainProduct = [];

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

                $deductPerMainProduct[$mainProductId] = ($deductPerMainProduct[$mainProductId] ?? 0) + $qtyBase;
                $displayUnitPerMainProduct[$mainProductId] = $this->getDeliveryDisplayUnitId(
                    $detail, $transactionId, $warehouseUnitId
                );
                $warehouseUnitPerMainProduct[$mainProductId] = $warehouseUnitId;

                $this->deliveryMaterialDetailModel->insert([
                    'delivery_material_id' => $id,
                    'material_id'          => $penjahitDetailId,
                    'qty'                  => $qtyBase,
                    'qty_received'         => 0,
                    'price'                => 0,
                    'price_service'        => 0,
                ]);
            }

            foreach ($deductPerMainProduct as $mainProductId => $qtyBase) {
                if ($qtyBase <= 0) continue;
                $mainRow = $db->table('main_product_details')
                    ->where('main_product_id', $mainProductId)
                    ->where('subcon_id', $mainSubcon['id'])
                    ->get()
                    ->getRowArray();

                $product         = $this->mainProductModel->find($mainProductId);
                $warehouseUnitId = $warehouseUnitPerMainProduct[$mainProductId];
                $displayUnitId   = $displayUnitPerMainProduct[$mainProductId];

                if (!$mainRow) {
                    throw new \Exception("Stok subcon utama untuk material '{$product['name']}' tidak tersedia.");
                }
                if ((float) $mainRow['quantity'] < $qtyBase) {
                    $availDisplay  = $this->convertByUnitIds($warehouseUnitId, $displayUnitId, (float) $mainRow['quantity']);
                    $neededDisplay = $this->convertByUnitIds($warehouseUnitId, $displayUnitId, $qtyBase);
                    $unitRow       = $this->unitModel->find($displayUnitId);
                    $unitName      = $unitRow['name'] ?? '';
                    throw new \Exception(
                        "Stok subcon utama tidak cukup untuk material '{$product['name']}'. "
                        . "Tersedia: " . number_format($availDisplay, 3) . " $unitName, "
                        . "dibutuhkan: " . number_format($neededDisplay, 3) . " $unitName."
                    );
                }
                $newQty = (float) $mainRow['quantity'] - $qtyBase;
                $db->table('main_product_details')
                    ->where('id', (int) $mainRow['id'])
                    ->update([
                        'quantity'   => $newQty,
                        'updated_at' => date('Y-m-d H:i:s'),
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
            $mainSubcon = $this->subconModel->where('main', 1)->first();
            if (!$mainSubcon) {
                throw new \Exception('Subcon utama (PT IRC) belum diset.');
            }

            $oldDetails = $this->deliveryMaterialDetailModel
                ->where('delivery_material_id', $id)
                ->findAll();

            foreach ($oldDetails as $oldDetail) {
                $penjahitRow = $this->mainProductDetailModel->find($oldDetail['material_id']);
                if (!$penjahitRow) {
                    continue;
                }
                $mainProductId = (int) $penjahitRow['main_product_id'];
                $mainRow = $this->getOrCreateSubconStockRow($mainProductId, (int) $mainSubcon['id']);
                $this->adjustStock((int) $mainRow['id'], (float) $oldDetail['qty']);
            }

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
            $transactionId = (int) $delivery['transaction_id'];

            $mainSubcon = $this->subconModel->where('main', 1)->first();
            if (!$mainSubcon) {
                throw new \Exception('Subcon utama (PT IRC) belum diset.');
            }
            $transaction = $this->transactionModel->find($transactionId);
            if (!$transaction) {
                throw new \Exception('Transaction not found');
            }
            $penjahitSubconId = (int) $transaction['subcon_id'];

            $this->deliveryMaterialModel->update($id, ['status' => 'confirm']);

            $materials = json_decode($this->request->getPost('details'), true);
            if (!is_array($materials)) {
                $materials = [];
            }

            foreach ($materials as $value) {
                $detail = $this->deliveryMaterialDetailModel->find($value['id']);
                if (!$detail) {
                    continue;
                }

                // qty_received dari form. Form mengirimkan qty_received dalam satuan delivery (display unit).
                // Sebelum disimpan, konversi ke satuan warehouse agar konsisten dengan stok (`qty` sudah base unit).
                $penjahitDetailId = (int) $detail['material_id'];
                $penjahitRow      = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris BOM material (id=$penjahitDetailId) tidak ditemukan");
                }
                $mainProductId    = (int) $penjahitRow['main_product_id'];
                $product          = $this->mainProductModel->find($mainProductId);
                $warehouseUnitId  = (int) $product['unit_id'];

                $qtyDeliveredBase = (float) $detail['qty']; // sudah base unit dari step create

                // qty_received dari form dianggap dalam satuan display delivery — konversi ke base via unit_conversions.
                $displayUnitId = $this->getDeliveryDisplayUnitId(
                    ['original_product_id' => $penjahitDetailId],
                    $transactionId,
                    $warehouseUnitId
                );
                $qtyReceivedBase = (float) $this->convertByUnitIds(
                    $displayUnitId,
                    $warehouseUnitId,
                    (float) $value['qty_received']
                );

                if ($qtyReceivedBase > $qtyDeliveredBase + 1e-9) {
                    throw new \Exception(
                        "Qty diterima ($qtyReceivedBase) tidak boleh lebih besar dari qty delivery ($qtyDeliveredBase) untuk material '{$product['name']}'."
                    );
                }

                // Simpan qty_received (dalam base unit, agar konsisten dengan qty)
                $this->deliveryMaterialDetailModel->update($detail['id'], [
                    'qty_received' => $qtyReceivedBase,
                ]);

                // 1) Tambah ke stok subcon TRANSACTION (penjahit) sebesar qty_received (base unit)
                $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                $this->adjustStock((int) $penjahitStock['id'], $qtyReceivedBase);

                // 2) Selisih (delivered - received) kembali ke subcon MAIN
                $diff = $qtyDeliveredBase - $qtyReceivedBase;
                if ($diff > 0) {
                    $mainStock = $this->getOrCreateSubconStockRow($mainProductId, (int) $mainSubcon['id']);
                    $this->adjustStock((int) $mainStock['id'], $diff);
                }

                // 3) Release reservasi stok sebesar fisik yg sampai (capped oleh sisa reservasi aktif).
                if ($transactionId > 0 && $qtyReceivedBase > 0) {
                    ServiceFactory::stockReservationRepository()->releaseByMaterial(
                        transactionId: $transactionId,
                        materialId: $penjahitDetailId,
                        maxQty: $qtyReceivedBase,
                        reason: 'delivery_confirm',
                    );
                }
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to approve delivery material');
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
