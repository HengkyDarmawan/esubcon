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
    protected $productModel;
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

    private function convertToBaseUnit($fromUnitId, $toUnitId, $quantity)
    {
        if ($fromUnitId == $toUnitId) {
            return $quantity;
        }

        $conversion = $this->unitConversionModel
            ->where('unit_id', $toUnitId)
            ->where('unit_id2', $fromUnitId)
            ->first();

        if ($conversion) {
            return $quantity * ($conversion['ratio'] / $conversion['ratio2']);
        }

        $conversion = $this->unitConversionModel
            ->where('unit_id', $fromUnitId)
            ->where('unit_id2', $toUnitId)
            ->first();

        if ($conversion) {
            return $quantity * ($conversion['ratio2'] / $conversion['ratio']);
        }

        throw new \Exception("No conversion found between unit $fromUnitId and unit $toUnitId");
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
            
            $transaction = $this->transactionModel->find($this->request->getPost('transaction_id'));
            if (!$transaction) {
                throw new \Exception('Transaction not found');
            }
            
            $productQtyToReduce = [];
            
            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }
                
                $originalProductId = $detail['original_product_id'];
                $originalProduct = $this->mainProductModel
                ->select("
                    main_products.*,
                    main_product_details.id as main_product_detail_id,
                    main_product_details.main_product_id,
                    main_product_details.subcon_id,
                    main_product_details.quantity,
                    main_product_details.qty_temporary
                ")
                ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                ->where('main_product_details.subcon_id',$transaction['subcon_id'])
                ->where('main_product_details.id', $originalProductId)
                ->get()->getFirstRow();
                
                if (!$originalProduct) {
                    throw new \Exception("Original product with ID $originalProductId not found");
                }
                
                $qtyInBaseUnit = 0;
                
                if (isset($detail['is_clone']) && $detail['is_clone'] === true) {
                    $qtyInBaseUnit = $this->convertToBaseUnit(
                        $detail['target_unit_id'],
                        $originalProduct['unit_id'],
                        $detail['qty']
                    );
                } else {
                    $qtyInBaseUnit = $detail['qty'];
                }
                
                if (!isset($productQtyToReduce[$originalProductId])) {
                    $productQtyToReduce[$originalProductId] = 0;
                }
                $productQtyToReduce[$originalProductId] += $qtyInBaseUnit;
            }
            
            foreach ($productQtyToReduce as $productId => $totalQty) {
                if ($totalQty > 0) {
                    $product = $this->mainProductModel
                    ->select("
                        main_products.*,
                        main_product_details.main_product_id,
                        main_product_details.subcon_id,
                        main_product_details.quantity,
                        main_product_details.qty_temporary
                    ")
                    ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                    ->where('main_product_details.subcon_id',$transaction['subcon_id'])
                    ->where('main_product_details.id', $productId)
                    ->get()->getFirstRow();

                    if ($product) {
                        if ($product->quantity < $totalQty) {
                            throw new \Exception("Insufficient stock for product {$product->name}. Available: {$product->quantity}, Required: {$totalQty}");
                        }
                        
                        $newQty = $product->quantity - $totalQty;
                        $this->mainProductDetailModel->update($productId, [
                            'quantity' => max(0, $newQty)
                        ]);
                    }
                }
            }
            
            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }
                
                $today = date("Y-m-d");
                $query = $this->mainProductModel
                ->select("
                    main_products.*,
                    main_product_details.*,
                    main_product_details.id as main_product_detail_id,
                    'nama service' as service_name,
                    COALESCE(sd.grand_total_price, 0) as grand_total_price_per_pcs,
                    '0' as grand_total_price_per_pcs2
                ")
                ->join('main_pricelist_details sd', "sd.main_product_id = main_products.id", 'left')
                ->join('main_pricelists s', "sd.main_pricelist_id = s.id", 'left')
                ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                // ->join('main_pricelists s2', "services.id = s2.service_id AND '$today' BETWEEN s2.start_date AND s2.end_date", 'left')
                // ->join('main_pricelist_details sd2', "s2.id = sd2.main_pricelist_id", 'left')
                ->where('main_product_details.id',$detail['original_product_id'])
                ->where("DATE(s.start_date) <=", $today)
                ->where("DATE(s.end_date) >=", $today)
                ->get();

                if ( $query == false) {
                    $originalProduct = [];
                    return redirect()->back()->with('error', 'Pricelist product not found '.$detail['original_product_id']);
                }else{
                    $originalProduct = $query->getRowArray();                
                    if ($originalProduct == null) {
                        return redirect()->back()->with('error', 'Pricelist product not found '.$detail['original_product_id']);
                    }
                }
                
                $targetUnitId = isset($detail['is_clone']) && $detail['is_clone'] === true 
                    ? $detail['target_unit_id'] 
                    : $originalProduct['unit_id'];
                
                $subconId = $transaction['subcon_id'] ?? $originalProduct['subcon_id'];
                
                $secondProductId = $this->secondProductModel->findOrCreate(
                    $originalProduct['code'],
                    $originalProduct['name'],
                    $targetUnitId,
                    $subconId,
                    $detail['qty'],
                    isset($detail['is_clone']) && $detail['is_clone'] === true ? 0 : 1
                );
                
                $detailData = [
                    'delivery_product_id' => $deliveryId,
                    'product_id' => $originalProduct['main_product_detail_id'],
                    'qty' => $detail['qty'],
                    'price' => (int)$originalProduct['grand_total_price_per_pcs'],
                    'price_service' => (int)$originalProduct['grand_total_price_per_pcs2']
                ];
                
                $this->deliveryProductDetailModel->insert($detailData);
            }
            
            $db->transComplete();
            
            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to create delivery product');
            }
            
            addLogHistory(session()->get('user_id'), 'CREATE', 'Delivery Product');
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
            $transaction = $this->transactionModel->find($delivery['transaction_id']);
            if (!$transaction) {
                throw new \Exception('Transaction not found');
            }
            
            $oldDetails = $this->deliveryProductDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();
            
            $oldProductQty = [];
            
            foreach ($oldDetails as $oldDetail) {
                $secondProduct = $this->secondProductModel->find($oldDetail['product_id']);
                if ($secondProduct) {
                    $originalProduct = $this->mainProductModel
                        ->where('code', $secondProduct['code'])
                        ->first();
                    
                    if ($originalProduct) {
                        $qtyInBaseUnit = $this->convertToBaseUnit(
                            $secondProduct['unit_id'],
                            $originalProduct['unit_id'],
                            $oldDetail['qty']
                        );
                        
                        if (!isset($oldProductQty[$originalProduct['id']])) {
                            $oldProductQty[$originalProduct['id']] = 0;
                        }
                        $oldProductQty[$originalProduct['id']] += $qtyInBaseUnit;
                    }
                    
                    $this->secondProductModel->updateQuantity(
                        $oldDetail['product_id'], 
                        $oldDetail['qty'], 
                        'subtract'
                    );
                }
            }
            
            foreach ($oldProductQty as $productId => $qty) {
                if ($qty > 0) {
                    $product = $this->mainProductModel
                    ->select("
                        main_products.*,
                        main_product_details.main_product_id,
                        main_product_details.subcon_id,
                        main_product_details.quantity,
                        main_product_details.qty_temporary
                    ")
                    ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                    ->where('main_product_details.subcon_id',$transaction['subcon_id'])
                    ->where('main_product_details.id', $productId)
                    ->get()->getFirstRow();

                    if ($product) {
                        $newQty = $product['quantity'] + $qty;
                        $this->mainProductDetailModel->update($productId, ['quantity' => $newQty]);
                    }
                }
            }

            $deliveryData = [
                'date' => $this->request->getPost('date')
            ];
            $this->deliveryProductModel->update($id, $deliveryData);

            $this->deliveryProductDetailModel->deleteByDeliveryId($id);

            $details = json_decode($this->request->getPost('details'), true);
            
            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            $productQtyToReduce = [];
            
            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }
                
                $originalProductId = $detail['original_product_id'];
                $originalProduct = $this->secondProductModel->find($originalProductId);
                
                if (!$originalProduct) {
                    throw new \Exception("Original product with ID $originalProductId not found");
                }
                
                $qtyInBaseUnit = 0;
                
                if (isset($detail['is_clone']) && $detail['is_clone'] === true) {
                    $qtyInBaseUnit = $this->convertToBaseUnit(
                        $detail['target_unit_id'],
                        $originalProduct['unit_id'],
                        $detail['qty']
                    );
                } else {
                    $qtyInBaseUnit = $detail['qty'];
                }
                
                if (!isset($productQtyToReduce[$originalProductId])) {
                    $productQtyToReduce[$originalProductId] = 0;
                }
                $productQtyToReduce[$originalProductId] += $qtyInBaseUnit;
            }
            
            foreach ($productQtyToReduce as $productId => $totalQty) {
                if ($totalQty > 0) {
                    $product = $this->mainProductModel
                    ->select("
                        main_products.*,
                        main_product_details.main_product_id,
                        main_product_details.subcon_id,
                        main_product_details.quantity,
                        main_product_details.qty_temporary
                    ")
                    ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                    ->where('main_product_details.subcon_id',$transaction['subcon_id'])
                    ->where('main_product_details.id', $productId)
                    ->get()->getFirstRow();

                    if ($product) {
                        if ($product['quantity'] < $totalQty) {
                            throw new \Exception("Insufficient stock for product {$product['name']}. Available: {$product['quantity']}, Required: {$totalQty}");
                        }
                        
                        $newQty = $product['quantity'] - $totalQty;
                        $this->mainProductDetailDetailModel->update($productId, ['quantity' => max(0, $newQty)]);
                    }
                }
            }
            
            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }

                $originalProduct = $this->mainProductModel
                ->select("
                    main_products.*,
                    'nama service' as service_name,
                    COALESCE(s.grand_total_price_per_pcs, 0) as grand_total_price_per_pcs,
                    '0' as grand_total_price_per_pcs2
                ")
                ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                ->join('main_pricelists s', "main_products.id = s.product_id AND '$today' BETWEEN s.start_date AND s.end_date", 'left')
                ->join('main_pricelist_details sd', "s.id = sd.main_pricelist_id", 'left')
                // ->join('main_pricelists s2', "services.id = s2.service_id AND '$today' BETWEEN s2.start_date AND s2.end_date", 'left')
                // ->join('main_pricelist_details sd2', "s2.id = sd2.main_pricelist_id", 'left')
                ->where('main_product_details.id',$detail['original_product_id'])
                ->get()->getRowArray();
                
                $targetUnitId = isset($detail['is_clone']) && $detail['is_clone'] === true 
                    ? $detail['target_unit_id'] 
                    : $originalProduct['unit_id'];
                
                $subconId = $transaction['subcon_id'] ?? $originalProduct['subcon_id'];
                
                $secondProductId = $this->secondProductModel->findOrCreate(
                    $originalProduct['code'],
                    $originalProduct['name'],
                    $targetUnitId,
                    $subconId,
                    $detail['qty']
                );
                
                $detailData = [
                    'delivery_product_id' => $id,
                    'product_id' => $secondProductId,
                    'qty' => $detail['qty'],
                    'price' => $originalProduct['grand_total_price_per_pcs'],
                    'price_service' => $originalProduct['grand_total_price_per_pcs2']
                ];
                
                $this->deliveryProductDetailModel->insert($detailData);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to update delivery product');
            }

            addLogHistory(session()->get('user_id'), 'UPDATE', 'Delivery Product');
            return redirect()->to(route_to('dashboard.deliveryproducts'))
                ->with('success', 'Delivery product updated successfully');

        } catch (\Exception $e) {
            $db->transRollback();

            log_message('error', $e);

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
        $data_transaction = $this->transactionModel->where('id', $delivery['transaction_id'])->get()->getFirstRow();

        if ($delivery['status'] === 'confirm') {
            return redirect()->back()
                ->with('error', 'Cannot delete confirmed delivery product');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $oldDetails = $this->deliveryProductDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();
            
            foreach ($oldDetails as $oldDetail) {
                $secondProduct = $this->secondProductModel->find($oldDetail['product_id']);
                if ($secondProduct) {
                    $originalProduct = $this->mainProductModel
                    ->select("
                        main_products.*,
                        main_product_details.main_product_id,
                        main_product_details.subcon_id,
                        main_product_details.quantity,
                        main_product_details.qty_temporary
                    ")
                    ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                    ->where('main_product_details.subcon_id',$data_transaction['subcon_id'])
                    ->where('main_products.code', $secondProduct['code'])
                    ->get()->getFirstRow();
                    
                    if ($originalProduct) {
                        $qtyInBaseUnit = $this->convertToBaseUnit(
                            $secondProduct['unit_id'],
                            $originalProduct['unit_id'],
                            $oldDetail['qty']
                        );
                        $newQty = $originalProduct['quantity'] + $qtyInBaseUnit;
                        $this->mainProductDetailModel->update($originalProduct['id'], ['quantity' => $newQty]);
                    }
                    
                    $this->secondProductModel->updateQuantity(
                        $oldDetail['product_id'], 
                        $oldDetail['qty'], 
                        'subtract'
                    );
                }
            }
            
            $this->deliveryProductDetailModel->deleteByDeliveryId($id);
            $this->deliveryProductModel->delete($id);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to delete delivery product');
            }

            addLogHistory(session()->get('user_id'), 'DELETE', 'Delivery Product');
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
            addLogHistory(session()->get('user_id'), 'APPROVE', 'Delivery Product');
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
                    // $secondProduct = $this->secondProductModel->find($detail['product_id']);
                    // if ($secondProduct) {
                        // $originalProduct = $this->mainProductModel
                        //     ->where('code', $detail['code'])
                        //     ->first();
                        
                        // if ($originalProduct) {
                        //     if (!isset($deliveredQty[$originalProduct['id']])) {
                        //         $deliveredQty[$originalProduct['id']] = 0;
                        //     }
                            
                            $deliveredQty[$detail['product_id']] = 0;
                            $result = $this->deliveryProductModel
                            ->selectSum('delivery_product_details.qty_received', 'total_qty')
                            ->join('delivery_product_details', 'delivery_product_details.delivery_product_id = delivery_products.id')
                            ->where('delivery_products.status', 'confirm')
                            ->where('delivery_product_details.product_id', $detail['product_id'])
                            ->get()
                            ->getRow();
                            $qtyInBaseUnit = $result->total_qty ?? 0;

                            $deliveredQty[$detail['product_id']] += $qtyInBaseUnit;
                        // }
                    // }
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
                'Error: ' => $e->getMessage(),
                'in' => $e->getFile(),
                'on_line' => $e->getLine(),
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
                    'description' => $conv['ratio'] . ' : ' . $conv['ratio2']
                ];
            }
            
            foreach ($conversions2 as $conv) {
                $conversions[] = [
                    'target_unit_id' => $conv['unit_id'],
                    'target_unit_name' => $conv['unit_name'],
                    'ratio_from' => $conv['ratio2'],
                    'ratio_to' => $conv['ratio'],
                    'description' => $conv['ratio2'] . ' : ' . $conv['ratio']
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