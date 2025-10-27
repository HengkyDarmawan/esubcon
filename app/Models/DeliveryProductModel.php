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

    protected function reduceProductStock($deliveryProductId)
    {
        $detailModel = new DeliveryProductDetailModel();
        $db = \Config\Database::connect();

        $details = $detailModel->where('delivery_product_id', $deliveryProductId)->findAll();
        
        foreach ($details as $detail) {
            $db->table('products')
                ->where('id', $detail['product_id'])
                ->set('quantity', 'quantity - ' . (int)$detail['qty'], false)
                ->set('updated_at', date('Y-m-d H:i:s'))
                ->update();
        }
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

            $this->reduceProductStock($id);

            $deliveryDetailModel = new DeliveryProductDetailModel();
            $db = \Config\Database::connect();

            $deliveryDetails = $deliveryDetailModel
                ->where('delivery_product_id', $id)
                ->findAll();

            $receivedMap = [];
            foreach ($receivedDetails as $detail) {
                $receivedMap[$detail['product_id']] = $detail['qty_received'];
            }
            
            foreach ($deliveryDetails as $detail) {
                $productId = $detail['product_id'];
                $qtyReceived = $receivedMap[$productId];

                if ($detail['qty'] < $qtyReceived) {
                    throw new \Exception("Qty received ($qtyReceived) tidak boleh lebih besar dari qty delivery ($detail[qty])");
                }

                $db->table('delivery_product_details')
                    ->where('id', $detail['id'])
                    ->set('qty_received', (float)$qtyReceived)
                    ->set('updated_at', date('Y-m-d H:i:s'))
                    ->update();
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return [
                    'success' => false,
                    'message' => 'Gagal approve delivery product'
                ];
            }

            return [
                'success' => true,
                'message' => 'Delivery product berhasil di-approve.'
            ];

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Error approving delivery: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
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
        $delivery['details'] = $detailModel
            ->select('delivery_product_details.*, products.code as product_code, products.name as product_name, units.name as unit_name')
            ->join('products', 'products.id = delivery_product_details.product_id')
            ->join('units', 'units.id = products.unit_id', 'left')
            ->where('delivery_product_id', $id)
            ->findAll();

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