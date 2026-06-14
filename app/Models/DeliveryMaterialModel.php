<?php

namespace App\Models;

use CodeIgniter\Model;

class DeliveryMaterialModel extends Model
{
    protected $table            = 'delivery_materials';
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
                $newCode = 'DLVMT' . str_pad($number + 1, 6, '0', STR_PAD_LEFT);
            } else {
                $newCode = 'DLVMT000001';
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

        $detailModel = new DeliveryMaterialDetailModel();
        $transactionId = (int) $delivery['transaction_id'];

        // qty/qty_received di DB disimpan dalam BASE UNIT (main_products.unit_id).
        // Untuk UI ditambahkan display_qty / display_qty_received dalam satuan dari order
        // (material_order_details.unit2 jika ada). Lookup order detail dilakukan terpisah
        // agar tidak terjadi cross-join (1 transaksi bisa punya banyak material_orders).
        $details = $detailModel
            ->select("
                delivery_material_details.*,
                main_products.code as material_code,
                main_products.name as material_name,
                main_products.unit_id as base_unit_id,
                units.name as base_unit_name,
                transactions.code as transaction_code,
                transactions.id as transaction_id
            ")
            ->join('main_product_details', 'main_product_details.id = delivery_material_details.material_id', 'left')
            ->join('main_products', 'main_products.id = main_product_details.main_product_id', 'left')
            ->join('units', 'units.id = main_products.unit_id', 'left')
            ->join('delivery_materials', 'delivery_materials.id = delivery_material_details.delivery_material_id', 'left')
            ->join('transactions', 'transactions.id = delivery_materials.transaction_id', 'left')
            ->where('delivery_material_id', $id)
            ->findAll();

        $unitConversionModel = new UnitConversionModel();
        $unitModel           = new UnitModel();

        $convertViaTable = function (int $fromUnitId, int $toUnitId, float $qty) use ($unitConversionModel) {
            if ($fromUnitId === $toUnitId) return $qty;

            $conv = $unitConversionModel
                ->where('unit_id', $fromUnitId)
                ->where('unit_id2', $toUnitId)
                ->first();
            if ($conv) {
                return $qty * ((float) $conv['ratio2'] / (float) $conv['ratio']);
            }

            $conv = $unitConversionModel
                ->where('unit_id', $toUnitId)
                ->where('unit_id2', $fromUnitId)
                ->first();
            if ($conv) {
                return $qty * ((float) $conv['ratio'] / (float) $conv['ratio2']);
            }

            return $qty;
        };

        foreach ($details as &$detail) {
            // Lookup order conversion untuk baris ini (per material_id) — bukan via join.
            $orderRow = $this->db->table('material_order_details')
                ->select('material_order_details.unit1, material_order_details.unit2,
                          material_order_details.quantity_ordered, material_order_details.quantity_ordered2')
                ->join('material_orders', 'material_orders.id = material_order_details.material_order_id')
                ->where('material_orders.purchase_order_id', (int) ($detail['transaction_id'] ?? 0))
                ->where('material_order_details.material_id', (int) $detail['material_id'])
                ->get()->getFirstRow('array');

            $detail['order_unit1'] = $orderRow['unit1'] ?? null;
            $detail['order_unit2'] = $orderRow['unit2'] ?? null;
            $detail['order_qty1']  = $orderRow['quantity_ordered'] ?? null;
            $detail['order_qty2']  = $orderRow['quantity_ordered2'] ?? null;

            $qtyBase         = (float) $detail['qty'];
            $qtyReceivedBase = (float) ($detail['qty_received'] ?? 0);
            $warehouseUnitId = (int) ($detail['base_unit_id'] ?? 0);

            // Default: tampilkan dalam satuan gudang.
            $detail['display_unit_name']    = $detail['base_unit_name'] ?? '-';
            $detail['unit_name']            = $detail['base_unit_name'] ?? '-';
            $detail['display_qty']          = $qtyBase;
            $detail['display_qty_received'] = $qtyReceivedBase;

            // Cari display unit dari order (unit2 jika ada qty, else unit1).
            $displayUnitName = '';
            if (!empty($detail['order_unit2']) && (float) ($detail['order_qty2'] ?? 0) > 0) {
                $displayUnitName = $detail['order_unit2'];
            } elseif (!empty($detail['order_unit1'])) {
                $displayUnitName = $detail['order_unit1'];
            }

            if ($displayUnitName !== '' && $warehouseUnitId > 0) {
                $displayUnit = $unitModel->where('name', $displayUnitName)->first();
                if ($displayUnit) {
                    $displayUnitId = (int) $displayUnit['id'];
                    $detail['display_unit_name']    = $displayUnitName;
                    $detail['unit_name']            = $displayUnitName;
                    $detail['display_qty']          = $convertViaTable($warehouseUnitId, $displayUnitId, $qtyBase);
                    $detail['display_qty_received'] = $convertViaTable($warehouseUnitId, $displayUnitId, $qtyReceivedBase);
                }
            }
        }

        $delivery['details'] = $details;

        return $delivery;
    }

    public function getList($filters = [])
    {
        $builder = $this->select('delivery_materials.*, transactions.code as transaction_code')
            ->join('transactions', 'transactions.id = delivery_materials.transaction_id', 'left');

        if (isset($filters['status'])) {
            $builder->where('delivery_materials.status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $builder->where('delivery_materials.date >=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $builder->where('delivery_materials.date <=', $filters['date_to']);
        }

        if (session()->get('main') == 0) {
            $subconId = session()->get('subcon_id');
            $builder->where('subcon_id', $subconId);
        }

        if (isset($filters['search'])) {
            $builder->groupStart()
                ->like('delivery_materials.code', $filters['search'])
                ->orLike('transactions.code', $filters['search'])
                ->groupEnd();
        }

        return $builder->orderBy('delivery_materials.id', 'asc');
    }
}