<?php

namespace App\Models;

use CodeIgniter\Model;

class DeliveryProductDetailModel extends Model
{
    protected $table            = 'delivery_product_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['delivery_product_id', 'product_id', 'transaction_id', 'qty', 'qty_received','price','price_service'];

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
        'delivery_product_id' => 'required|integer',
        'product_id'          => 'required|integer',
        'qty'                 => 'required|decimal|greater_than[0]'
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['checkDeliveryStatus'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = ['checkDeliveryStatus'];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = ['checkDeliveryStatus'];
    protected $afterDelete    = [];

    protected function checkDeliveryStatus(array $data)
    {
        $deliveryProductId = null;
        
        if (isset($data['data']['delivery_product_id'])) {
            $deliveryProductId = $data['data']['delivery_product_id'];
        } elseif (isset($data['id'])) {
            $detail = $this->find($data['id'][0] ?? $data['id']);
            if ($detail) {
                $deliveryProductId = $detail['delivery_product_id'];
            }
        }

        if ($deliveryProductId) {
            $deliveryModel = new DeliveryProductModel();
            $delivery = $deliveryModel->find($deliveryProductId);

            if ($delivery && $delivery['status'] === 'confirm') {
                throw new \Exception('Tidak dapat mengubah detail. Delivery product sudah di-approve.');
            }
        }

        return $data;
    }

    public function getDetailWithProduct($deliveryProductId)
    {
        return $this->select('delivery_product_details.*, second_products.code as product_code, second_products.name as product_name, second_products.quantity, units.name as unit_name')
            ->join('second_products', 'second_products.id = delivery_product_details.product_id')
            ->join('units', 'units.id = second_products.unit_id', 'left')
            ->where('delivery_product_id', $deliveryProductId)
            ->findAll();
    }

    public function insertBatchDetails($deliveryProductId, $details)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $deliveryModel = new DeliveryProductModel();
            $delivery = $deliveryModel->find($deliveryProductId);

            if (!$delivery) {
                throw new \Exception('Delivery product tidak ditemukan');
            }

            if ($delivery['status'] === 'confirm') {
                throw new \Exception('Tidak dapat menambah detail. Delivery product sudah di-approve.');
            }

            foreach ($details as $detail) {
                $this->insert([
                    'delivery_product_id' => $deliveryProductId,
                    'product_id'          => $detail['product_id'], 
                    'qty'                 => $detail['qty']
                ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return [
                    'success' => false,
                    'message' => 'Gagal menyimpan detail'
                ];
            }

            return [
                'success' => true,
                'message' => 'Detail berhasil disimpan'
            ];
        } catch (\Exception $e) {
            $db->transRollback();
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    public function deleteByDeliveryId($deliveryProductId)
    {
        return $this->where('delivery_product_id', $deliveryProductId)->delete();
    }
}