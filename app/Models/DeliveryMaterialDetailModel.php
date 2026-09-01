<?php

namespace App\Models;

use CodeIgniter\Model;

class DeliveryMaterialDetailModel extends Model
{
    protected $table            = 'delivery_material_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['delivery_material_id', 'material_id', 'transaction_id', 'qty', 'qty_received', 'qty_base', 'unit_id', 'base_unit_id', 'unit_display_id', 'qty_display', 'price', 'price_service'];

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
    protected $validationRules = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    protected function checkDeliveryStatus(array $data)
    {
        $deliveryMaterialId = null;
        
        if (isset($data['data']['delivery_material_id'])) {
            $deliveryMaterialId = $data['data']['delivery_material_id'];
        } elseif (isset($data['id'])) {
            $detail = $this->find($data['id'][0] ?? $data['id']);
            if ($detail) {
                $deliveryMaterialId = $detail['delivery_material_id'];
            }
        }

        if ($deliveryMaterialId) {
            $deliveryModel = new DeliveryMaterialModel();
            $delivery = $deliveryModel->find($deliveryMaterialId);

            if ($delivery && $delivery['status'] === 'confirm') {
                throw new \Exception('Tidak dapat mengubah detail. Delivery material sudah di-approve.');
            }
        }

        return $data;
    }

    public function getDetailWithProduct($deliveryMaterialId)
    {
        return $this->select('delivery_material_details.*, main_products.code as material_code, main_products.name as material_name, main_product_details.quantity, units.name as unit_name')
            ->join('main_product_details', 'main_product_details.id = delivery_material_details.material_id')
            ->join('main_products', 'main_products.id = main_product_details.main_product_id')
            ->join('units', 'units.id = main_products.unit_id', 'left')
            ->where('delivery_material_id', $deliveryMaterialId)
            ->findAll();
    }

    public function insertBatchDetails($deliveryMaterialId, $details)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $deliveryModel = new DeliveryMaterialModel();
            $delivery = $deliveryModel->find($deliveryMaterialId);

            if (!$delivery) {
                throw new \Exception('Delivery material tidak ditemukan');
            }

            if ($delivery['status'] === 'confirm') {
                throw new \Exception('Tidak dapat menambah detail. Delivery material sudah di-approve.');
            }

            foreach ($details as $detail) {
                $this->insert([
                    'delivery_material_id' => $deliveryMaterialId,
                    'material_id'         => $detail['material_id'],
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

    public function deleteByDeliveryId($deliveryMaterialId)
    {
        return $this->where('delivery_material_id', $deliveryMaterialId)->delete();
    }
}