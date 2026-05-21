<?php

namespace App\Models;

use CodeIgniter\Model;

class DeliveryProductModel extends Model
{
    protected $table            = 'delivery_products';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['date', 'transaction_id', 'code', 'status'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules = [
        'date'           => 'required|valid_date',
        'transaction_id' => 'required|integer',
        'code'           => 'permit_empty|max_length[100]',
        'status'         => 'required|in_list[pending,confirm]'
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['generateCode'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    protected function generateCode(array $data)
    {
        if (!isset($data['data']['code']) || empty($data['data']['code'])) {
            $last = $this->orderBy('id', 'DESC')->first();

            if ($last) {
                $lastCode = $last['code'];
                $number = (int) substr($lastCode, 3);
                $newCode = 'DLV' . str_pad($number + 1, 6, '0', STR_PAD_LEFT);
            } else {
                $newCode = 'DLV000001';
            }

            $data['data']['code'] = $newCode;
        }

        return $data;
    }

    private function convertToBaseUnit($fromUnitId, $toUnitId, $quantity)
    {
        if ($fromUnitId == $toUnitId) {
            return $quantity;
        }

        $conversionModel = new UnitConversionModel();

        $conversion = $conversionModel
            ->where('unit_id', $toUnitId)
            ->where('unit_id2', $fromUnitId)
            ->first();

        if ($conversion) {
            return $quantity * ($conversion['ratio'] / $conversion['ratio2']);
        }

        $conversion = $conversionModel
            ->where('unit_id', $fromUnitId)
            ->where('unit_id2', $toUnitId)
            ->first();

        if ($conversion) {
            return $quantity * ($conversion['ratio2'] / $conversion['ratio']);
        }

        throw new \Exception("No conversion found between unit $fromUnitId and unit $toUnitId");
    }

    public function approveDelivery($id, $receivedDetails = [])
    {
        $delivery = $this->find($id);
       
        if (!$delivery) {
            return [
                'success' => false,
                'message' => 'Delivery product tidak ditemukan'
            ];
        }

        if ($delivery['status'] === 'confirm') {
            return [
                'success' => false,
                'message' => 'Delivery product sudah di-approve sebelumnya'
            ];
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->update($id, [
                'status' => 'confirm',
                'updated_by' => session()->get('user_id')
            ]);


            $deliveryDetailModel = new DeliveryProductDetailModel();
            $secondProductModel = new SecondProductModel();
            $mainProductModel = new MainProductModel();
            $mainProductDetailModel = new MainProductDetailModel();
            $subconModel = new SubconModel();

            $deliveryDetails = $deliveryDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();

            $receivedMap = [];
            foreach ($receivedDetails as $detail) {
                $receivedMap[$detail['product_id']] = $detail['qty_received'];
            }
            
            $mainSubcon = $subconModel->where('main', 1)->first();
            
            if (!$mainSubcon) {
                throw new \Exception("Main subcon (main=1) tidak ditemukan");
            }
            
            foreach ($deliveryDetails as $detail) {
                $secondProductId = $detail['product_id'];
                $qtyDelivered = $detail['qty'];
                $qtyReceived = $receivedMap[$secondProductId] ?? 0;

                if ($qtyDelivered < $qtyReceived) {
                    throw new \Exception("Qty received ($qtyReceived) tidak boleh lebih besar dari qty delivery ($qtyDelivered)");
                }
                if ($qtyReceived < $qtyDelivered) {
                    $qtyReceived = $qtyDelivered-$qtyReceived;
                }

                $db->table('delivery_product_details')
                    ->where('id', $detail['id'])
                    ->set('qty_received', (float)$qtyReceived)
                    ->set('updated_at', date('Y-m-d H:i:s'))
                    ->update();

                $secondProduct = $secondProductModel->find($secondProductId);
                if ($secondProduct) {
                    $qtyDifference = $qtyDelivered - $qtyReceived;

                    $db->table('second_products')
                        ->where('id', $secondProductId)
                        ->set('quantity', (float)$qtyDifference)
                        ->set('updated_at', date('Y-m-d H:i:s'))
                        ->update();
                    
                    $originalProducts = $secondProductModel
                        ->where('code', $secondProduct['code'])
                        ->where('subcon_id', $secondProduct['subcon_id'])
                        ->where('main', 1)
                        ->findAll();
                    
                    $originalProduct = null;
                    foreach ($originalProducts as $prod) {
                        $originalProduct = $prod;
                        break;
                    }
                    
                    // if ($qtyDifference > 0) {
                    //     if ($originalProduct) {
                    //         $qtyDiffInBaseUnit = $this->convertToBaseUnit(
                    //             $secondProduct['unit_id'],
                    //             $originalProduct['unit_id'],
                    //             $qtyDifference
                    //         );

                    //         $productOrigin = $mainProductModel
                    //             ->select("
                    //                 main_products.id,
                    //                 main_products.quantity
                    //             ")
                    //             ->join('main_product_details', 'main_product_details.main_product_id = main_products.id','left')
                    //             ->where('code', $originalProduct['code'])
                    //             ->where('unit_id', $originalProduct['unit_id'])
                    //             ->where('subcon_id', $secondProduct['subcon_id'])
                    //             ->first();

                    //             echo json_encode($originalProduct);die;
                    //         if ($productOrigin) {
                    //             $newQty = $productOrigin['quantity'] + $qtyDiffInBaseUnit;
                    //             $mainProductModel->update($productOrigin['id'], [
                    //                 'quantity' => $newQty
                    //             ]);
                    //         }
                    //     }
                    // }

                    // $mainSubconProduct = $mainProductModel
                    //     ->select("
                    //         main_products.id,
                    //         main_product_details.quantity
                    //     ")
                    //     ->join('main_product_details', 'main_product_details.main_product_id = main_products.id','left')
                    //     ->where('code', $secondProduct['code'])
                    //     ->where('unit_id', $secondProduct['unit_id'])
                    //     ->where('subcon_id', $mainSubcon['id'])
                    //     ->first();

                    // if ($mainSubconProduct) {
                    //     $newQtyMain = $mainSubconProduct['quantity'] + $qtyReceived;
                    //     $mainProductModel->update($mainSubconProduct['id'], [
                    //         'quantity' => $newQtyMain
                    //     ]);
                    // } else {
                    //     $main_product_data = $mainProductModel
                    //     ->where('code', $secondProduct['code'])
                    //     ->first();

                    //     $newProductData = [
                    //         'main_product_id' => $main_product_data['id'],
                    //         'subcon_id' => $mainSubcon['id'],
                    //         'quantity' => $qtyReceived,
                    //         'created_by' => session()->get('user_id'),
                    //         'updated_by' => session()->get('user_id'),
                    //     ];
                    //     $mainProductDetailModel->insert($newProductData);
                    // }
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {

    $dbError = $db->error();
echo json_encode($dbError);die;
    return [
        'success' => false,
        'message' => 'Gagal approve delivery product',
        'error' => $dbError
    ];
}

            return [
                'success' => true,
                'message' => 'Delivery product berhasil di-approve dan stok selisih dikembalikan ke subcon utama.'
            ];

        }catch (\Exception $e) {

    $dbError = $db->error();

    $db->transRollback();

    return [
        'success' => false,
        'message' => $e->getMessage(),
        'line' => $e->getLine(),
        'file' => $e->getFile(),
        'db_error' => $dbError
    ];
}
    }

    public function getWithDetails($id)
    {
        $delivery = $this->find($id);
        
        if (!$delivery) {
            return null;
        }

        $detailModel = new DeliveryProductDetailModel();
        $secondProductModel = new SecondProductModel();
        $mainProductModel = new MainProductModel();
        $mainProductDetailModel = new MainProductDetailModel();
        
        $details = $detailModel
            ->select("
                delivery_product_details.*, 
                main_products.code as product_code, 
                main_products.name as product_name, 
                main_products.unit_id, 
                units.name as unit_name, 
                transactions.code as transaction_code
            ")
            ->join('main_product_details', 'main_product_details.id = delivery_product_details.product_id','left')
            ->join('main_products', 'main_products.id = main_product_details.main_product_id','left')
            ->join('units', 'units.id = main_products.unit_id', 'left')
            ->join('delivery_products', 'delivery_products.id = delivery_product_details.delivery_product_id', 'left')
            ->join('transactions', 'transactions.id = delivery_products.transaction_id', 'left')
            ->where('delivery_product_id', $id)
            ->findAll();
        
        foreach ($details as &$detail) {
            $secondProduct = $secondProductModel->find($detail['product_id']);
            
            if ($secondProduct) {
                $originalProduct = $mainProductModel
                    ->where('code', $secondProduct['code'])
                    ->first();
                
                if ($originalProduct) {
                    $detail['original_product_id'] = $originalProduct['id'];
                    $detail['original_product_code'] = $originalProduct['code'];
                    $detail['original_product_name'] = $originalProduct['name'];
                    $detail['original_unit_id'] = $originalProduct['unit_id'];
                    
                    $unitModel = new UnitModel();
                    $originalUnit = $unitModel->find($originalProduct['unit_id']);
                    $detail['original_unit_name'] = $originalUnit ? $originalUnit['name'] : '-';
                    
                    $detail['is_clone'] = ($secondProduct['unit_id'] != $originalProduct['unit_id']);
                }
            }
        }
        
        $delivery['details'] = $details;

        return $delivery;
    }

    public function getList($filters = [])
    {
        $builder = $this->select('delivery_products.*, transactions.code as transaction_code')
            ->join('transactions', 'transactions.id = delivery_products.transaction_id', 'left');

        if (isset($filters['status'])) {
            $builder->where('delivery_products.status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $builder->where('delivery_products.date >=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $builder->where('delivery_products.date <=', $filters['date_to']);
        }

        if (session()->get('main') == 0) {
            $subconId = session()->get('subcon_id');
            $builder->where('subcon_id', $subconId);
        }

        if (isset($filters['search'])) {
            $builder->groupStart()
                ->like('delivery_products.code', $filters['search'])
                ->orLike('transactions.code', $filters['search'])
                ->groupEnd();
        }

        return $builder->orderBy('delivery_products.id', 'asc');
    }
}