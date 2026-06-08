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

class DeliveryMaterial extends BaseController
{
    protected $deliveryMaterialModel;
    protected $deliveryMaterialDetailModel;
    protected $transactionModel;
    protected $transactionDetailModel;
    protected $productModel;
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
            
            $deliveryId = $this->deliveryMaterialModel->insert($deliveryData);
            
            if (!$deliveryId) {
                throw new \Exception('Failed to create delivery material');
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
                $originalProduct = $this->mainProductDetailModel
                ->select("
                    main_products.*,
                    main_product_details.main_product_id,
                    main_product_details.subcon_id,
                    main_product_details.quantity,
                    main_product_details.qty_temporary
                ")
                ->join('main_products', 'main_products.id = main_product_details.main_product_id','left')
                ->where('main_product_details.subcon_id',$transaction['subcon_id'])
                ->where('main_product_details.id', $originalProductId)
                ->get()->getFirstRow();

                $newQty = $originalProduct->quantity - $detail['qty'];
                $this->mainProductDetailModel->update($originalProductId, [
                    'quantity' => max(0, $newQty)
                ]);
                
                $detailData = [
                    'delivery_material_id' => $deliveryId,
                    'material_id' => $originalProductId,
                    'qty' => $detail['qty'],
                    'price' => 0,
                    'price_service' => 0
                ];
                
                $this->deliveryMaterialDetailModel->insert($detailData);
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

            $errorMessage = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'db_error' => $db->error()
            ];

            echo '<pre>';
            print_r($errorMessage);
            die;
        }
    }

    public function update($id)
    {
        $delivery = $this->deliveryMaterialModel->find($id);
        
        if (!$delivery) {
            return redirect()->back()
                ->with('error', 'Delivery material not found');
        }

        if ($delivery['status'] === 'confirm') {
            return redirect()->back()
                ->with('error', 'Cannot update confirmed delivery material');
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
            
            $oldDetails = $this->deliveryMaterialDetailModel
                ->where('delivery_material_id', $id)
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
            $this->deliveryMaterialModel->update($id, $deliveryData);

            $this->deliveryMaterialDetailModel->deleteByDeliveryId($id);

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
                    throw new \Exception("Original material with ID $originalProductId not found");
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
                            throw new \Exception("Insufficient stock for material {$product['name']}. Available: {$product['quantity']}, Required: {$totalQty}");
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
                    'delivery_material_id' => $id,
                    'product_id' => $secondProductId,
                    'qty' => $detail['qty'],
                    'price' => $originalProduct['grand_total_price_per_pcs'],
                    'price_service' => $originalProduct['grand_total_price_per_pcs2']
                ];
                
                $this->deliveryMaterialDetailModel->insert($detailData);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to update delivery material');
            }

            addLogHistory(session()->get('user_id'), 'UPDATE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material updated successfully');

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
        $delivery = $this->deliveryMaterialModel->find($id);
        
        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery material not found');
        }
        $data_transaction = $this->transactionModel->where('id', $delivery['transaction_id'])->get()->getFirstRow();

        if ($delivery['status'] === 'confirm') {
            return redirect()->back()
                ->with('error', 'Cannot delete confirmed delivery material');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $oldDetails = $this->deliveryMaterialDetailModel
                ->where('delivery_material_id', $id)
                ->findAll();
            
            foreach ($oldDetails as $oldDetail) {
                $originalProduct = $this->mainProductModel
                ->select("
                    main_products.*,
                    main_product_details.main_product_id,
                    main_product_details.subcon_id,
                    main_product_details.quantity,
                    main_product_details.qty_temporary
                ")
                ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                ->where('main_product_details.id',$oldDetail['material_id'])
                ->get()->getFirstRow();

                $newQty = $originalProduct->quantity + $oldDetail['qty'];
                $this->mainProductDetailModel->update($oldDetail['material_id'], [
                    'quantity' => $newQty
                ]);
            }
            
            $this->deliveryMaterialDetailModel->deleteByDeliveryId($id);
            $this->deliveryMaterialModel->delete($id);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to delete delivery material');
            }

            addLogHistory(session()->get('user_id'), 'DELETE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material deleted successfully');

        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function updateStatus($id)
    {
        $delivery = $this->deliveryMaterialModel->find($id);
        
        if (!$delivery) {
            return redirect()->back()->with('error', 'Delivery material not found');
        }

        if ($delivery['status'] === 'confirm') {
            return redirect()->back()
                ->with('error', 'Cannot approve confirmed delivery material');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->deliveryMaterialModel->update($id,[
                'status' => 'confirm'
            ]);
            
            $materials = json_decode($this->request->getPost('details'),true);
            foreach ($materials as $i => $value) {
                $detail = $this->deliveryMaterialDetailModel->where('id', $value['id'])->get()->getFirstRow();
                if ($detail) {
                    $qty_received = $materials[$i]['qty_received'];
                    $qty = $detail->qty;

                    if ($qty_received > $qty) {
                        throw new \Exception("Qty received ($qty_received) tidak boleh lebih besar dari qty delivery ($qty)");
                    }elseif ($qty_received < $qty) {
                        $main_detail = $this->mainProductDetailModel->where('id',$value['material_id'])->get()->getFirstRow();
                        $qty_update = $main_detail->quantity + ($qty-$qty_received);
                        if ($main_detail) {
                            $this->mainProductDetailModel->update($value['material_id'], [
                                'quantity' => $qty_update
                            ]);
                        }
                    }

                    $main_detail = $this->mainProductDetailModel->where('id',$value['material_id'])->get()->getFirstRow();
                    if ($main_detail) {
                        $mainSubcon = $this->subconModel->where('main', 1)->get()->getFirstRow();
                        $get_material_subcon = $this->mainProductDetailModel->where('subcon_id', $mainSubcon->id)->where('main_product_id', $main_detail->main_product_id)->get()->getFirstRow();
                        if ($get_material_subcon == null) {
                            $this->mainProductDetailModel->insert([
                                'main_product_id' => $main_detail->main_product_id,
                                'subcon_id' => $mainSubcon->id,
                                'quantity' => $qty_received,
                                'created_by' => session()->get('user_id'),
                                'updated_by' => session()->get('user_id'),
                                'qty_temporary' => 0,
                            ]);
                        }else{
                            $qty_main_subcon = $get_material_subcon->quantity + $qty_received;
                            $this->mainProductDetailModel->where([
                                'subcon_id' => $mainSubcon->id,
                                'main_product_id' => $main_detail->main_product_id,
                            ])->update(null,[
                                'quantity' => $qty_main_subcon
                            ]);
                        }
                    }
                    $this->deliveryMaterialDetailModel->update($value['id'], [
                        'qty_received' => $qty_received
                    ]);
                    
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Failed to approve delivery material');
            }

            addLogHistory(session()->get('user_id'), 'APPROVE', 'Delivery material');
            return redirect()->to(route_to('dashboard.deliverymaterials'))
                ->with('success', 'Delivery material approved successfully');

        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage());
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
            $transaction = $this->transactionModel->getWithDetailDelivery($transactionId);
            
            if (!$transaction) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transaction not found'
                ]);
            }
            
            $existingDeliveries = $this->deliveryMaterialModel
                ->where('transaction_id', $transactionId)
                ->findAll();

            $deliveredQty = [];
            
            foreach ($existingDeliveries as $delivery) {
                $details = $this->deliveryMaterialDetailModel
                    ->where('delivery_material_id', $delivery['id'])
                    ->findAll();
                
                foreach ($details as $detail) {
                    $secondProduct = $this->secondProductModel->find($detail['material_id']);
                    if ($secondProduct) {
                        $originalProduct = $this->mainProductModel
                            ->where('code', $secondProduct['code'])
                            ->first();
                        
                        if ($originalProduct) {
                            if (!isset($deliveredQty[$originalProduct['id']])) {
                                $deliveredQty[$originalProduct['id']] = 0;
                            }
                            
                            $qtyInBaseUnit = $this->convertToBaseUnit(
                                $secondProduct['unit_id'],
                                $originalProduct['unit_id'],
                                $detail['qty']
                            );
                            $deliveredQty[$originalProduct['id']] += $qtyInBaseUnit;
                        }
                    }
                }
            }
            
            foreach ($transaction['details'] as $no => $detail) {
                foreach ($detail['boms'] as $no_d => $detail_d) {
                    $detail[$no]['boms'][$no_d]['delivered_qty'] = $detail_d['delivered_qty'];
                    $detail[$no]['boms'][$no_d]['remaining_qty'] = $detail_d['materials_quantity'];
                }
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
            $delivery = $this->deliveryMaterialModel->getWithDetails($deliveryId);
            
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