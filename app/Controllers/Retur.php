<?php

namespace App\Controllers;

use App\Models\UnitModel;
use App\Models\ReturModel;
use App\Models\Transactions;
use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\ReturDetailModel;
use App\Models\SecondProductModel;
use App\Controllers\BaseController;
use App\Models\UnitConversionModel;
use App\Models\DeliveryProductModel;

class Retur extends BaseController
{
    protected $returModel;
    protected $returDetailModel;
    protected $transactionModel;
    protected $deliveryProductModel;
    protected $secondProductModel;
    protected $mainProductModel;
    protected $mainProductDetailModel;
    protected $unitConversionModel;
    protected $unitModel;

    public function __construct()
    {
        $this->returModel = new ReturModel();
        $this->returDetailModel = new ReturDetailModel();
        $this->transactionModel = new Transactions();
        $this->deliveryProductModel = new DeliveryProductModel();
        $this->secondProductModel = new SecondProductModel();
        $this->mainProductModel = new MainProductModel();
        $this->mainProductDetailModel = new MainProductDetailModel();
        $this->unitConversionModel = new UnitConversionModel();
        $this->unitModel = new UnitModel();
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
            'retur_type' => 'required|in_list[transaction,delivery]',
            'notes' => 'permit_empty|max_length[500]',
            'details' => 'required'
        ];

        $returType = $this->request->getPost('retur_type');
        if ($returType === 'transaction') {
            $rules['transaction_id'] = 'required|integer';
        } else {
            $rules['delivery_product_id'] = 'required|integer';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors())
                ->with('error', 'Validation failed');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $returData = [
                'date' => $this->request->getPost('date'),
                'retur_type' => $returType,
                'notes' => $this->request->getPost('notes'),
                'status' => 'pending',
                'created_by' => session()->get('user_id')
            ];

            if ($returType === 'transaction') {
                $returData['transaction_id'] = $this->request->getPost('transaction_id');
            } else {
                $returData['delivery_product_id'] = $this->request->getPost('delivery_product_id');
            }

            $returId = $this->returModel->insert($returData);

            if (!$returId) {
                throw new \Exception('Failed to create retur');
            }

            $details = json_decode($this->request->getPost('details'), true);

            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            // dd($details);

            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }

                $detailData = [
                    'retur_id' => $returId,
                    'qty' => $detail['qty'],
                    'reason' => $detail['reason'] ?? null
                ];

                if ($returType === 'transaction') {
                    $detailData['material_id'] = $detail['material_id'];
                } else {
                    $delivery = $this->deliveryProductModel->find($this->request->getPost('delivery_product_id'));
                    $subconId = $this->transactionModel->find($delivery['transaction_id'])['subcon_id'];
                    $secondProduct = $this->secondProductModel->where('id', $detail['product_id'])->where('subcon_id', $subconId)->first();
                    $originalProduct = $this->mainProductModel
                    ->select("
                        main_products.*,
                        main_product_details.main_product_id,
                        main_product_details.subcon_id,
                        main_product_details.quantity,
                        main_product_details.qty_temporary
                    ")
                    ->join('main_product_details', 'main_products.id = main_product_details.main_product_id','left')
                    ->where('code', $secondProduct['code'])
                    ->where('subcon_id', $subconId)
                    ->first();
                    $detailData['product_id'] = $originalProduct['id'];
                    $detailData['qty'] = $this->convertToBaseUnit($secondProduct['unit_id'], $originalProduct['unit_id'], $detail['qty']);
                    $detailData['unit_id'] = $secondProduct['unit_id'];
                }

                $status = $this->returDetailModel->insert($detailData);

            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to create retur');
            }

            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', 'Retur created successfully');

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', $e);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function update($id)
    {
        $retur = $this->returModel->find($id);

        if (!$retur) {
            return redirect()->back()
                ->with('error', 'Retur not found');
        }

        if ($retur['status'] === 'approved') {
            return redirect()->back()
                ->with('error', 'Cannot update approved retur');
        }

        $validation = \Config\Services::validation();

        $rules = [
            'date' => 'required|valid_date',
            'notes' => 'permit_empty|max_length[500]',
            'details' => 'required'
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
            $returData = [
                'date' => $this->request->getPost('date'),
                'notes' => $this->request->getPost('notes')
            ];

            $this->returModel->update($id, $returData);

            $this->returDetailModel->deleteByReturId($id);

            $details = json_decode($this->request->getPost('details'), true);

            if (empty($details)) {
                throw new \Exception('Details cannot be empty');
            }

            foreach ($details as $detail) {
                if ($detail['qty'] <= 0) {
                    continue;
                }

                $detailData = [
                    'retur_id' => $id,
                    'qty' => $detail['qty'],
                    'reason' => $detail['reason'] ?? null
                ];

                if ($retur['retur_type'] === 'transaction') {
                    $detailData['material_id'] = $detail['material_id'];
                } else {
                    // $delivery = $this->deliveryProductModel->find($detail['delivery_product_id']);
                    // $subconId = $this->transactionModel->find($delivery['transaction_id'])['subcon_id'];
                    // $secondProduct = $this->secondProductModel->where('id', $detail['product_id'])->where('subcon_id', $subconId)->first();
                    // $originalProduct = $this->productModel->where('code', $secondProduct['code'])->where('subcon_id', $subconId)->where('is_active', true)->first();
                    $detailData['product_id'] = $detail['product_id'];
                    // $detailData['qty'] = $this->convertToBaseUnit($secondProduct['unit_id'], $originalProduct['unit_id'], $detail['qty']);
                }

                $this->returDetailModel->insert($detailData);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to update retur');
            }

            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', 'Retur updated successfully');

        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        $retur = $this->returModel->find($id);

        if (!$retur) {
            return redirect()->back()
                ->with('error', 'Retur not found');
        }

        if ($retur['status'] === 'approved') {
            return redirect()->back()
                ->with('error', 'Cannot delete approved retur');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->returDetailModel->deleteByReturId($id);
            $this->returModel->delete($id);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->with('error', 'Failed to delete retur');
            }

            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', 'Retur deleted successfully');

        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function confirm($id)
    {
        $result = $this->returModel->confirmRetur($id);

        if ($result['success']) {
            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', $result['message']);
        } else {
            return redirect()->back()
                ->with('error', $result['message']);
        }
    }
    
    public function approve($id)
    {
        $result = $this->returModel->approveRetur($id);

        if ($result['success']) {
            return redirect()->to(route_to('dashboard.retur'))
                ->with('success', $result['message']);
        } else {
            return redirect()->back()
                ->with('error', $result['message']);
        }
    }

    public function getTransactionMaterials()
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

            $materials = [];
            foreach ($transaction['details'] as $detail) {
                if (isset($detail['boms']) && is_array($detail['boms'])) {
                    foreach ($detail['boms'] as $bom) {
                        $materials[] = [
                            'material_id' => $bom['material_id'],
                            'material_code' => $bom['product_code'] . ' - ' . $bom['material_code'],
                            'material_name' => $bom['material_name'],
                            'unit_name' => $bom['unit_name'],
                            'quantity' => $bom['materials_quantity']
                        ];
                    }
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'transaction' => $transaction,
                    'materials' => $materials
                ]
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function getDeliveryProducts()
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

    public function getReturDetails()
    {
        $returId = $this->request->getGet('retur_id');

        if (!$returId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Retur ID is required'
            ]);
        }

        try {
            $retur = $this->returModel->getWithDetails($returId);

            if (!$retur) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Retur not found'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $retur
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}