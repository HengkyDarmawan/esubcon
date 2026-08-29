<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Support\ServiceFactory;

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

    /**
     * Nomor dokumen diserahkan ke DocumentCodeService (§62, §72).
     *
     * Isi lama method ini menghasilkan nomor dengan membaca baris terakhir
     * (atau menghitung baris hari ini) lalu menambah satu — dua request
     * bersamaan menerima nomor yang sama. Lihat temuan audit H-01.
     *
     * @see \App\Services\DocumentCodeService::next()
     */
    protected function generateCode(array $data)
    {
        if (empty($data['data']['code'])) {
            $data['data']['code'] = ServiceFactory::documentCodeService()->next('delivery_material');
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

        // qty di DB disimpan dalam DISPLAY UNIT (IRC unit, mis. kg).
        // qty_received disimpan dalam BASE UNIT (main_products.unit_id, mis. gram).
        // Untuk UI: display_qty = qty as-is; display_qty_received dikonversi base→display.
        $details = $detailModel
            ->select("
                delivery_material_details.*,
                delivery_material_details.transaction_id AS detail_transaction_id,
                main_products.code as material_code,
                main_products.name as material_name,
                main_products.unit_id as base_unit_id,
                units.name as base_unit_name,
                tx_detail.code as transaction_code
            ")
            ->join('main_product_details', 'main_product_details.id = delivery_material_details.material_id', 'left')
            ->join('main_products', 'main_products.id = main_product_details.main_product_id', 'left')
            ->join('units', 'units.id = main_products.unit_id', 'left')
            ->join('transactions tx_detail', 'tx_detail.id = delivery_material_details.transaction_id', 'left')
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
            $detailTxId = (int) ($detail['detail_transaction_id'] ?? 0);

            // Lookup order row untuk mengetahui display unit (unit2/unit1) dari transaksi material
            $orderRow = $this->db->table('material_order_details')
                ->select('material_order_details.unit1, material_order_details.unit2,
                          material_order_details.quantity_ordered, material_order_details.quantity_ordered2,
                          material_order_details.is_others_material')
                ->join('material_orders', 'material_orders.id = material_order_details.material_order_id')
                ->where('material_orders.purchase_order_id', $detailTxId)
                ->where('material_order_details.material_id', (int) $detail['material_id'])
                ->get()->getFirstRow('array');

            $detail['order_unit1'] = $orderRow['unit1'] ?? null;
            $detail['order_unit2'] = $orderRow['unit2'] ?? null;
            $detail['order_qty1']  = $orderRow['quantity_ordered'] ?? null;
            $detail['order_qty2']  = $orderRow['quantity_ordered2'] ?? null;
            // Normalisasi boolean (pgsql mengembalikan 't'/'f') → 1/0 agar JS parseInt bekerja
            $detail['is_others_material'] = db_bool($orderRow['is_others_material'] ?? null) ? 1 : 0;

            // qty = display unit as-is (IRC unit, mis. kg)
            // qty_received = base unit (mis. gram) — perlu dikonversi ke display untuk UI
            $qtyDisplay      = (float) $detail['qty'];
            $qtyReceivedBase = (float) ($detail['qty_received'] ?? 0);
            $warehouseUnitId = (int) ($detail['base_unit_id'] ?? 0);

            // Default: display unit = base unit (jika tidak ada konversi)
            $detail['display_unit_name']    = $detail['base_unit_name'] ?? '-';
            $detail['unit_name']            = $detail['base_unit_name'] ?? '-';
            $detail['display_qty']          = $qtyDisplay;
            $detail['display_qty_received'] = $qtyReceivedBase;

            // Tentukan display unit dari order (unit2 jika ada qty, else unit1)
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
                    // qty sudah dalam display unit — tidak perlu konversi
                    $detail['display_qty']          = $qtyDisplay;
                    // qty_received dalam base unit — konversi ke display unit
                    $detail['display_qty_received'] = $convertViaTable($warehouseUnitId, $displayUnitId, $qtyReceivedBase);
                }
            }
        }

        $delivery['details'] = $details;

        return $delivery;
    }

    public function getList($filters = [])
    {
        $builder = $this->select("
            delivery_materials.*,
            transactions.code as transaction_code,
            (
                SELECT STRING_AGG(DISTINCT t2.code, ', ' ORDER BY t2.code)
                FROM delivery_material_details dmd2
                JOIN transactions t2 ON t2.id = dmd2.transaction_id
                WHERE dmd2.delivery_material_id = delivery_materials.id
            ) as all_transaction_codes
        ")
        ->join('transactions', 'transactions.id = delivery_materials.transaction_id', 'left');

        if (!empty($filters['status'])) {
            $builder->where('delivery_materials.status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $builder->where('delivery_materials.date >=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $builder->where('delivery_materials.date <=', $filters['date_to']);
        }

        if (!empty($filters['transaction_id'])) {
            $txId = (int) $filters['transaction_id'];
            $builder->where("delivery_materials.id IN (
                SELECT delivery_material_id FROM delivery_material_details
                WHERE transaction_id = $txId
            )", null, false);
        }

        if (! ServiceFactory::companyScopeService()->canSeeAllSubcons()) {
            $subconId = (int) ServiceFactory::companyScopeService()->subconId();
            // Delivery "milik" penjahit bila transaksi header ATAU salah satu transaksi
            // detail ber-subcon = penjahit. Header menangani delivery single-transaksi
            // (termasuk yang belum punya detail); detail menangani multi-transaksi.
            $builder->where("(
                delivery_materials.transaction_id IN (
                    SELECT id FROM transactions WHERE subcon_id = $subconId
                )
                OR delivery_materials.id IN (
                    SELECT dmd.delivery_material_id
                    FROM delivery_material_details dmd
                    JOIN transactions tx ON tx.id = dmd.transaction_id
                    WHERE tx.subcon_id = $subconId
                )
            )", null, false);
        }

        if (!empty($filters['search'])) {
            $builder->groupStart()
                ->like('delivery_materials.code', $filters['search'])
                ->orLike('transactions.code', $filters['search'])
                ->groupEnd();
        }

        return $builder->orderBy('delivery_materials.id', 'DESC');
    }
}