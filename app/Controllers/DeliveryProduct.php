<?php

namespace App\Controllers;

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

    private function convertByUnitIds($fromUnitId, $toUnitId, $quantity)
    {
        if ((int) $fromUnitId === (int) $toUnitId) {
            return (float) $quantity;
        }

        $conv = $this->unitConversionModel
            ->where('unit_id', $fromUnitId)
            ->where('unit_id2', $toUnitId)
            ->first();
        if ($conv) {
            return $quantity * ((float) $conv['ratio2'] / (float) $conv['ratio']);
        }

        $conv = $this->unitConversionModel
            ->where('unit_id', $toUnitId)
            ->where('unit_id2', $fromUnitId)
            ->first();
        if ($conv) {
            return $quantity * ((float) $conv['ratio'] / (float) $conv['ratio2']);
        }

        throw new \Exception("Konversi unit tidak ditemukan ($fromUnitId → $toUnitId)");
    }

    /**
     * Konversi delivery qty (display/target unit) → satuan gudang (main_products.unit_id).
     * Untuk produk, biasanya display unit = warehouse unit (rasio 1:1).
     */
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

        // Tidak ada clone → qty sudah dalam satuan gudang.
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

            $penjahitSubconId = (int) $transaction['subcon_id'];
            if ($penjahitSubconId <= 0) {
                throw new \Exception('Subcon transaksi (penjahit) tidak valid.');
            }

            $details = json_decode($this->request->getPost('details'), true);
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            $deliveryId = $this->deliveryProductModel->insert([
                'date'           => $this->request->getPost('date'),
                'transaction_id' => $transactionId,
                'status'         => 'pending',
            ]);
            if (!$deliveryId) {
                throw new \Exception('Failed to create delivery product');
            }

            // Akumulasi pengurangan per main_product_id untuk validasi stok.
            $deductPerMainProduct = [];

            foreach ($details as $detail) {
                if ((float) $detail['qty'] <= 0) {
                    continue;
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

                if (!isset($deductPerMainProduct[$mainProductId])) {
                    $deductPerMainProduct[$mainProductId] = 0.0;
                }
                $deductPerMainProduct[$mainProductId] += $qtyBase;

                $this->deliveryProductDetailModel->insert([
                    'delivery_product_id' => $deliveryId,
                    'product_id'          => $penjahitDetailId,
                    'qty'                 => $qtyBase,
                    'qty_received'        => 0,
                    'price'               => 0,
                    'price_service'       => 0,
                ]);
            }

            // Kurangi stok subcon TRANSACTION (penjahit). Direct DB query agar tidak
            // terjebak state builder Model antar iterasi loop.
            foreach ($deductPerMainProduct as $mainProductId => $qtyBase) {
                if ($qtyBase <= 0) continue;

                $penjahitStock = $db->table('main_product_details')
                    ->where('main_product_id', $mainProductId)
                    ->where('subcon_id', $penjahitSubconId)
                    ->get()
                    ->getRowArray();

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

                $newQty = (float) $penjahitStock['quantity'] - $qtyBase;
                $db->table('main_product_details')
                    ->where('id', (int) $penjahitStock['id'])
                    ->update([
                        'quantity'   => $newQty,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to create delivery product');
            }

            addLogHistory(session()->get('user_id'), 'CREATE', 'Delivery Product');
            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product created successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryProduct::create] ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function update($id)
    {
        $delivery = $this->deliveryProductModel->find($id);

        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery product not found');
        }
        if ($delivery['status'] === 'confirm') {
            return redirect()->back()->with('error', 'Cannot update confirmed delivery product');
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
            $transaction = $this->transactionModel->find($delivery['transaction_id']);
            if (!$transaction) {
                throw new \Exception('Transaction not found');
            }
            $penjahitSubconId = (int) $transaction['subcon_id'];

            // Step 1: revert qty lama ke stok subcon TRANSACTION.
            $oldDetails = $this->deliveryProductDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();

            foreach ($oldDetails as $oldDetail) {
                $penjahitRow = $this->mainProductDetailModel->find($oldDetail['product_id']);
                if (!$penjahitRow) continue;
                $mainProductId = (int) $penjahitRow['main_product_id'];
                $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                $this->adjustStock((int) $penjahitStock['id'], (float) $oldDetail['qty']);
            }

            $this->deliveryProductDetailModel->deleteByDeliveryId($id);

            // Step 2: header update
            $this->deliveryProductModel->update($id, [
                'date' => $this->request->getPost('date'),
            ]);

            $details = json_decode($this->request->getPost('details'), true);
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            $deductPerMainProduct = [];

            foreach ($details as $detail) {
                if ((float) $detail['qty'] <= 0) {
                    continue;
                }

                $penjahitDetailId = (int) $detail['original_product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris produk (id=$penjahitDetailId) tidak ditemukan");
                }
                $mainProductId   = (int) $penjahitRow['main_product_id'];
                $product         = $this->mainProductModel->find($mainProductId);
                $warehouseUnitId = (int) $product['unit_id'];
                $qtyBase = $this->deliveryQtyToWarehouse($detail, $warehouseUnitId);

                $deductPerMainProduct[$mainProductId] = ($deductPerMainProduct[$mainProductId] ?? 0) + $qtyBase;

                $this->deliveryProductDetailModel->insert([
                    'delivery_product_id' => $id,
                    'product_id'          => $penjahitDetailId,
                    'qty'                 => $qtyBase,
                    'qty_received'        => 0,
                    'price'               => 0,
                    'price_service'       => 0,
                ]);
            }

            foreach ($deductPerMainProduct as $mainProductId => $qtyBase) {
                if ($qtyBase <= 0) continue;
                $penjahitStock = $db->table('main_product_details')
                    ->where('main_product_id', $mainProductId)
                    ->where('subcon_id', $penjahitSubconId)
                    ->get()
                    ->getRowArray();
                if (!$penjahitStock) {
                    $product = $this->mainProductModel->find($mainProductId);
                    throw new \Exception("Stok subcon penjahit untuk produk '{$product['name']}' belum ada.");
                }
                if ((float) $penjahitStock['quantity'] < $qtyBase) {
                    $product = $this->mainProductModel->find($mainProductId);
                    throw new \Exception("Stok subcon penjahit tidak cukup untuk produk '{$product['name']}'.");
                }
                $newQty = (float) $penjahitStock['quantity'] - $qtyBase;
                $db->table('main_product_details')
                    ->where('id', (int) $penjahitStock['id'])
                    ->update([
                        'quantity'   => $newQty,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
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
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        $delivery = $this->deliveryProductModel->find($id);

        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery product not found');
        }
        if ($delivery['status'] === 'confirm') {
            return redirect()->back()->with('error', 'Cannot delete confirmed delivery product');
        }

        $transaction = $this->transactionModel->find($delivery['transaction_id']);
        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaction not found');
        }
        $penjahitSubconId = (int) $transaction['subcon_id'];

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $oldDetails = $this->deliveryProductDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();

            foreach ($oldDetails as $oldDetail) {
                $penjahitRow = $this->mainProductDetailModel->find($oldDetail['product_id']);
                if (!$penjahitRow) continue;
                $mainProductId = (int) $penjahitRow['main_product_id'];
                $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                $this->adjustStock((int) $penjahitStock['id'], (float) $oldDetail['qty']);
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
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function updateStatus($id)
    {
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

        $transaction = $this->transactionModel->find($delivery['transaction_id']);
        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaction not found');
        }
        $penjahitSubconId = (int) $transaction['subcon_id'];

        $mainSubcon = $this->subconModel->where('main', 1)->first();
        if (!$mainSubcon) {
            return redirect()->back()->with('error', 'Subcon utama (PT IRC) belum diset.');
        }

        // Map product_id (penjahit's main_product_details.id) → qty_received (display unit)
        $receivedMap = [];
        foreach ($receivedDetails as $r) {
            $receivedMap[(int) $r['product_id']] = (float) $r['qty_received'];
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->deliveryProductModel->update($id, [
                'status' => 'confirm',
            ]);

            $deliveryDetails = $this->deliveryProductDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();

            foreach ($deliveryDetails as $detail) {
                $penjahitDetailId = (int) $detail['product_id'];
                $penjahitRow = $this->mainProductDetailModel->find($penjahitDetailId);
                if (!$penjahitRow) {
                    throw new \Exception("Baris produk (id=$penjahitDetailId) tidak ditemukan");
                }
                $mainProductId   = (int) $penjahitRow['main_product_id'];
                $product         = $this->mainProductModel->find($mainProductId);
                $warehouseUnitId = (int) $product['unit_id'];

                $qtyDeliveredBase = (float) $detail['qty']; // base unit
                $qtyReceivedDisplay = $receivedMap[$penjahitDetailId] ?? 0;

                // qty_received pakai unit gudang (untuk produk, biasanya tidak ada konversi).
                // Konversi defensif: jika unit display berbeda, pakai unit_conversions.
                $qtyReceivedBase = (float) $qtyReceivedDisplay; // produk: tanpa konversi

                if ($qtyReceivedBase > $qtyDeliveredBase + 1e-9) {
                    throw new \Exception(
                        "Qty diterima ($qtyReceivedBase) tidak boleh lebih besar dari qty delivery ($qtyDeliveredBase) untuk produk '{$product['name']}'."
                    );
                }

                $this->deliveryProductDetailModel->update($detail['id'], [
                    'qty_received' => $qtyReceivedBase,
                ]);

                // 1) Tambah qty_received ke stok subcon MAIN (PT IRC)
                $mainStock = $this->getOrCreateSubconStockRow($mainProductId, (int) $mainSubcon['id']);
                $this->adjustStock((int) $mainStock['id'], $qtyReceivedBase);

                // 2) Selisih (delivered - received) dikembalikan ke subcon TRANSACTION (penjahit)
                $diff = $qtyDeliveredBase - $qtyReceivedBase;
                if ($diff > 0) {
                    $penjahitStock = $this->getOrCreateSubconStockRow($mainProductId, $penjahitSubconId);
                    $this->adjustStock((int) $penjahitStock['id'], $diff);
                }
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to approve delivery product');
            }

            addLogHistory(session()->get('user_id'), 'APPROVE', 'Delivery Product');
            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product approved successfully');

        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[DeliveryProduct::updateStatus] ' . $e->getMessage());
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
            $transaction = $this->transactionModel->getWithDetails($transactionId);

            if (!$transaction) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transaction not found',
                ]);
            }

            // Hitung delivered qty dari delivery sebelumnya yg sudah confirm.
            $deliveredQty = [];
            foreach ($transaction['details'] as $d) {
                $productId = (int) $d['product_id'];
                $sum = $this->deliveryProductModel
                    ->selectSum('delivery_product_details.qty_received', 'total_qty')
                    ->join('delivery_product_details', 'delivery_product_details.delivery_product_id = delivery_products.id')
                    ->where('delivery_products.status', 'confirm')
                    ->where('delivery_product_details.product_id', $productId)
                    ->get()->getRow();

                $deliveredQty[$productId] = (float) ($sum->total_qty ?? 0);
            }

            foreach ($transaction['details'] as &$detail) {
                $productId = (int) $detail['product_id'];
                $delivered = $deliveredQty[$productId] ?? 0;
                $detail['delivered_qty'] = $delivered;
                $orderedQty = (float) ($detail['product']['products_quantity'] ?? 0);
                $detail['remaining_qty'] = max($orderedQty - $delivered, 0);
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
