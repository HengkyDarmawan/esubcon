<?php

namespace App\Controllers;

use App\Models\DeliveryProductModel;
use App\Models\DeliveryProductDetailModel;
use App\Models\Transactions;
use App\Models\TransactionDetail;
use App\Models\ProductModel;

class DeliveryProduct extends BaseController
{
    protected $deliveryProductModel;
    protected $deliveryProductDetailModel;
    protected $transactionModel;
    protected $transactionDetailModel;
    protected $productModel;

    public function __construct()
    {
        $this->deliveryProductModel = new DeliveryProductModel();
        $this->deliveryProductDetailModel = new DeliveryProductDetailModel();
        $this->transactionModel = new Transactions();
        $this->transactionDetailModel = new TransactionDetail();
        $this->productModel = new ProductModel();
    }

    public function create()
    {
        $validation = \Config\Services::validation();
        
        $rules = [
            'date' => 'required|valid_date',
            'transaction_id' => 'required|integer',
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
            $deliveryData = [
                'date' => $this->request->getPost('date'),
                'transaction_id' => $this->request->getPost('transaction_id'),
                'status' => 'pending'
            ];

            $deliveryId = $this->deliveryProductModel->insert($deliveryData);

            if (!$deliveryId) {
                throw new \Exception('Failed to create delivery product');
            }

            $details = json_decode($this->request->getPost('details'), true);
            
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }

                $detailData = [
                    'delivery_product_id' => $deliveryId,
                    'product_id' => $detail['product_id'],
                    'qty' => $detail['qty']
                ];

                $this->deliveryProductDetailModel->insert($detailData);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to create delivery product');
            }

            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product created successfully');

        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function update($id)
    {
        $delivery = $this->deliveryProductModel->find($id);
        
        if (!$delivery) {
            return redirect()->back()
                ->with('error', 'Delivery product not found');
        }

        if ($delivery['status'] === 'confirm') {
            return redirect()->back()
                ->with('error', 'Cannot update confirmed delivery product');
        }

        $validation = \Config\Services::validation();
        
        $rules = [
            'date' => 'required|valid_date',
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
            $deliveryData = [
                'date' => $this->request->getPost('date')
            ];

            $this->deliveryProductModel->update($id, $deliveryData);

            $this->deliveryProductDetailModel->deleteByDeliveryId($id);

            $details = json_decode($this->request->getPost('details'), true);
            
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }

                $detailData = [
                    'delivery_product_id' => $id,
                    'product_id' => $detail['product_id'],
                    'qty' => $detail['qty']
                ];

                $this->deliveryProductDetailModel->insert($detailData);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to update delivery product');
            }

            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product updated successfully');

        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        $delivery = $this->deliveryProductModel->find($id);
        
        if (!$delivery) {
            return redirect()->back()
                ->with('error', 'Delivery product not found');
        }

        if ($delivery['status'] === 'confirm') {
            return redirect()->back()
                ->with('error', 'Cannot delete confirmed delivery product');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->deliveryProductDetailModel->deleteByDeliveryId($id);
            
            $this->deliveryProductModel->delete($id);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to delete delivery product');
            }

            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product deleted successfully');

        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function updateStatus($id)
    {
        $detailsJson = $this->request->getPost('details');
        
        if (!$detailsJson) {
            return redirect()->back()->with('error', 'Received quantities are required');
        }

        $receivedDetails = json_decode($detailsJson, true);
        
        if (!is_array($receivedDetails) || empty($receivedDetails)) {
            return redirect()->back()->with('error', 'Invalid received quantities data');
        }

        $result = $this->deliveryProductModel->approveDelivery($id, $receivedDetails);
        
        if ($result['success']) {
            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', $result['message']);
        } else {
            return redirect()->back()
                ->with('error', $result['message']);
        }
    }

    public function getTransactionDetails()
    {
        $transactionId = $this->request->getGet('transaction_id');
        
        if (!$transactionId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Transaction ID is required'
            ]);
        }

        try {
            $transaction = $this->transactionModel->getWithDetails($transactionId);
            
            if (!$transaction) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transaction not found'
                ]);
            }
            
            $existingDeliveries = $this->deliveryProductModel
                ->where('transaction_id', $transactionId)
                ->findAll();

            $deliveredQty = [];
            
            foreach ($existingDeliveries as $delivery) {
                $details = $this->deliveryProductDetailModel
                    ->where('delivery_product_id', $delivery['id'])
                    ->findAll();
                
                foreach ($details as $detail) {
                    if (!isset($deliveredQty[$detail['product_id']])) {
                        $deliveredQty[$detail['product_id']] = 0;
                    }
                    $deliveredQty[$detail['product_id']] += $detail['qty'];
                }
            }
            
            foreach ($transaction['details'] as &$detail) {
                $productId = $detail['product_id'];
                $delivered = $deliveredQty[$productId] ?? 0;
                $detail['delivered_qty'] = $delivered;
                $detail['remaining_qty'] = $detail['product']['products_quantity'];
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $transaction
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
    
    public function getDeliveryDetails()
    {
        $deliveryId = $this->request->getGet('delivery_id');
        
        if (!$deliveryId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Delivery ID is required'
            ]);
        }

        try {
            $delivery = $this->deliveryProductModel->getWithDetails($deliveryId);
            
            if (!$delivery) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Delivery not found'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $delivery
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}