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
        'transaction_id' => 'permit_empty|integer',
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
                // Support both old "DLV" prefix and new "DLVFG" prefix
                $number = str_starts_with($lastCode, 'DLVFG')
                    ? (int) substr($lastCode, 5)
                    : (int) substr($lastCode, 3);
                $newCode = 'DLVFG' . str_pad($number + 1, 5, '0', STR_PAD_LEFT);
            } else {
                $newCode = 'DLVFG00001';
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

    public function getWithDetails($id)
    {
        $delivery = $this->find($id);

        if (!$delivery) {
            return null;
        }

        $detailModel = new DeliveryProductDetailModel();

        $details = $detailModel
            ->select("
                delivery_product_details.*,
                delivery_product_details.transaction_id as detail_transaction_id,
                main_products.code as product_code,
                main_products.name as product_name,
                main_products.unit_id,
                units.name as unit_name,
                transactions.code as transaction_code
            ")
            ->join('main_product_details', 'main_product_details.id = delivery_product_details.product_id', 'left')
            ->join('main_products', 'main_products.id = main_product_details.main_product_id', 'left')
            ->join('units', 'units.id = main_products.unit_id', 'left')
            ->join('transactions', 'transactions.id = delivery_product_details.transaction_id', 'left')
            ->where('delivery_product_id', $id)
            ->findAll();

        $delivery['details'] = $details;

        return $delivery;
    }

    public function getList($filters = [])
    {
        $builder = $this->select("
            delivery_products.*,
            (SELECT GROUP_CONCAT(DISTINCT t2.code ORDER BY t2.code SEPARATOR ', ')
             FROM delivery_product_details dpd2
             JOIN transactions t2 ON t2.id = dpd2.transaction_id
             WHERE dpd2.delivery_product_id = delivery_products.id
            ) as all_transaction_codes
        ");

        if (!empty($filters['status'])) {
            $builder->where('delivery_products.status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('delivery_products.date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('delivery_products.date <=', $filters['date_to']);
        }

        if (session()->get('main') == 0) {
            $subconId = (int) session()->get('subcon_id');
            $builder->where("delivery_products.id IN (
                SELECT dpd.delivery_product_id FROM delivery_product_details dpd
                JOIN transactions tx ON tx.id = dpd.transaction_id
                WHERE tx.subcon_id = $subconId
            )", null, false);
        }

        if (!empty($filters['transaction_id'])) {
            $txId = (int) $filters['transaction_id'];
            $builder->where("delivery_products.id IN (
                SELECT delivery_product_id FROM delivery_product_details WHERE transaction_id = $txId
            )", null, false);
        }

        if (!empty($filters['search'])) {
            $search = $this->db->escapeLikeString($filters['search']);
            $builder->groupStart()
                ->like('delivery_products.code', $filters['search'])
                ->orWhere("delivery_products.id IN (
                    SELECT dpd3.delivery_product_id FROM delivery_product_details dpd3
                    JOIN transactions t3 ON t3.id = dpd3.transaction_id
                    WHERE t3.code LIKE '%{$search}%'
                )", null, false)
                ->groupEnd();
        }

        return $builder->orderBy('delivery_products.id', 'desc');
    }
}