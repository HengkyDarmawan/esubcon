<?php

namespace App\Controllers;

use App\Models\DeliveryProductModel;
use App\Models\DeliveryProductDetailModel;
use App\Models\Transactions;
use App\Models\TransactionDetail;
use App\Models\ProductModel;
use App\Models\UnitConversionModel;
use App\Models\UnitModel;

class DeliveryProduct extends BaseController
{
    protected $deliveryProductModel;
    protected $deliveryProductDetailModel;
    protected $transactionModel;
    protected $transactionDetailModel;
    protected $productModel;
    protected $unitConversionModel;
    protected $unitModel;

    public function __construct()
    {
        $this->deliveryProductModel = new DeliveryProductModel();
        $this->deliveryProductDetailModel = new DeliveryProductDetailModel();
        $this->transactionModel = new Transactions();
        $this->transactionDetailModel = new TransactionDetail();
        $this->productModel = new ProductModel();
        $this->unitConversionModel = new UnitConversionModel();
        $this->unitModel = new UnitModel();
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
            
            $productQtyUsed = [];
            
            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }
                
                if (isset($detail['is_clone']) && $detail['is_clone'] === true) {
                    $originalProductId = $detail['original_product_id'];
                    
                    if (!isset($productQtyUsed[$originalProductId])) {
                        $productQtyUsed[$originalProductId] = 0;
                    }
                    $productQtyUsed[$originalProductId] += $detail['original_qty_used'];
                }
            }
            
            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }
                
                if (isset($detail['is_clone']) && $detail['is_clone'] === true) {
                    $originalProduct = $this->productModel->find($detail['original_product_id']);
                    $productIdToUse = null;
                
                    $builder = $this->productModel; 
                    
                    $builder = $builder
                        ->where('code', $originalProduct['code'])
                        ->where('name', $originalProduct['name'])
                        ->where('unit_id', $detail['target_unit_id'])
                        ->where('is_active', true);

                    if (!empty($originalProduct['subcon_id'])) {
                        $builder->where('subcon_id', $originalProduct['subcon_id']);
                    } else {
                        $builder->where('subcon_id', null);
                    }

                    $existingProduct = $builder->first();
                    
                    if ($existingProduct) {
                        $newQty = $existingProduct['quantity'] + $detail['qty'];
                        $this->productModel->update($existingProduct['id'], [
                            'quantity' => $newQty
                        ]);
                        $productIdToUse = $existingProduct['id'];
                    } else {
                        $newProductData = [
                            'subcon_id' => $originalProduct['subcon_id'],
                            'code' => $originalProduct['code'],
                            'name' => $originalProduct['name'],
                            'unit_id' => $detail['target_unit_id'],
                            'is_active' => $originalProduct['is_active'],
                            'quantity' => $detail['qty']
                        ];
                    
                        $productIdToUse = $this->productModel->insert($newProductData);
                    }
                
                    $detailData = [
                        'delivery_product_id' => $deliveryId,
                        'product_id' => $productIdToUse,
                        'qty' => $detail['qty']
                    ];
                    
                    $this->deliveryProductDetailModel->insert($detailData);
                } else {
                    $detailData = [
                        'delivery_product_id' => $deliveryId,
                        'product_id' => $detail['product_id'],
                        'qty' => $detail['qty']
                    ];
                    
                    $this->deliveryProductDetailModel->insert($detailData);
                }
            }
            
            foreach ($productQtyUsed as $productId => $totalQtyUsed) {
                if ($totalQtyUsed > 0) {
                    $product = $this->productModel->find($productId);
                    if ($product) {
                        $newQty = $product['quantity'] - $totalQtyUsed;
                        $this->productModel->update($productId, [
                            'quantity' => max(0, $newQty)
                        ]);
                    }
                }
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

            $productQtyUsed = [];
            
            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }
                
                if (isset($detail['is_clone']) && $detail['is_clone'] === true) {
                    $originalProductId = $detail['original_product_id'];
                    
                    if (!isset($productQtyUsed[$originalProductId])) {
                        $productQtyUsed[$originalProductId] = 0;
                    }
                    $productQtyUsed[$originalProductId] += $detail['original_qty_used'];
                }
            }

            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }

                if (isset($detail['is_clone']) && $detail['is_clone'] === true) {
                    $originalProduct = $this->productModel->find($detail['original_product_id']);
                    $productIdToUse = null;
                
                    $builder = $this->productModel; 
                    
                    $builder = $builder
                        ->where('code', $originalProduct['code'])
                        ->where('name', $originalProduct['name'])
                        ->where('unit_id', $detail['target_unit_id'])
                        ->where('is_active', true);

                    if (!empty($originalProduct['subcon_id'])) {
                        $builder->where('subcon_id', $originalProduct['subcon_id']);
                    } else {
                        $builder->where('subcon_id', null);
                    }

                    $existingProduct = $builder->first();
                    
                    if ($existingProduct) {
                        $newQty = $existingProduct['quantity'] + $detail['qty'];
                        $this->productModel->update($existingProduct['id'], [
                            'quantity' => $newQty
                        ]);
                        $productIdToUse = $existingProduct['id'];
                    } else {
                        $newProductData = [
                            'subcon_id' => $originalProduct['subcon_id'],
                            'code' => $originalProduct['code'],
                            'name' => $originalProduct['name'],
                            'unit_id' => $detail['target_unit_id'],
                            'is_active' => $originalProduct['is_active'],
                            'quantity' => $detail['qty']
                        ];
                    
                        $productIdToUse = $this->productModel->insert($newProductData);
                    }
                    
                    $detailData = [
                        'delivery_product_id' => $id,
                        'product_id' => $productIdToUse,
                        'qty' => $detail['qty']
                    ];
                    
                    $this->deliveryProductDetailModel->insert($detailData);
                } else {
                    $detailData = [
                        'delivery_product_id' => $id,
                        'product_id' => $detail['product_id'],
                        'qty' => $detail['qty']
                    ];

                    $this->deliveryProductDetailModel->insert($detailData);
                }
            }

            foreach ($productQtyUsed as $productId => $totalQtyUsed) {
                if ($totalQtyUsed > 0) {
                    $product = $this->productModel->find($productId);
                    if ($product) {
                        $newQty = $product['quantity'] - $totalQtyUsed;
                        $this->productModel->update($productId, [
                            'quantity' => max(0, $newQty)
                        ]);
                    }
                }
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

    public function getUnitConversions()
    {
        $unitId = $this->request->getGet('unit_id');
        
        if (!$unitId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unit ID is required'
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
                    'target_unit_id' => $conv['unit_id2'],
                    'target_unit_name' => $conv['unit_name'],
                    'ratio_from' => $conv['ratio'],
                    'ratio_to' => $conv['ratio2'],
                    'description' => $conv['ratio'] . ' to ' . $conv['ratio2']
                ];
            }
            
            foreach ($conversions2 as $conv) {
                $conversions[] = [
                    'target_unit_id' => $conv['unit_id'],
                    'target_unit_name' => $conv['unit_name'],
                    'ratio_from' => $conv['ratio2'],
                    'ratio_to' => $conv['ratio'],
                    'description' => $conv['ratio2'] . ' to ' . $conv['ratio']
                ];
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $conversions
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}