<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseOrderDetail extends Model
{
    protected $table            = 'purchase_order_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'purchase_order_id',
        'product_id',
        'quantity',
        'delivery_schedule',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules = [];
    protected $validationMessages = [];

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

    public function getDetailsWithProducts($purchaseOrderId)
    {
        return $this->from('purchase_order_details pod')
                    ->select('pod.*, 
                             p.name as product_name,
                             p.code as product_code,
                             pr.price as product_price,
                             u.name as product_unit,
                             u.name as unit_name,
                             (pod.quantity * pr.price) as line_total')
                   // ->join('products p', 'p.id = pod.product_id')
                   // ->join('pricelists pr', 'pr.id = p.pricelist_id')

                   ->join('main_product_details pd', 'pd.id = pod.product_id')
                   ->join('main_products p', 'p.id = pd.main_product_id')
                   ->join('main_pricelist_details prd', "prd.main_product_id = p.id", 'left')
                   ->join('main_pricelists pr', "pr.id = prd.main_pricelist_id", 'left')
                   
                   ->join('units u', 'u.id = p.unit_id', 'left')
                   ->where('pod.purchase_order_id', $purchaseOrderId)
                   ->orderBy('pod.id', 'ASC')
                   ->findAll();
    }

    public function getDetailWithInfo($id)
    {
        return $this->select('pod.*, 
                             p.name as product_name,
                             p.code as product_code,
                             prd.total_price as product_price,
                             u.name as product_unit,
                             u.name as unit_name,
                             po.po_number,
                             po.po_date,
                             po.status as po_status,
                             (pod.quantity * prd.total_price) as line_total')

                   // ->join('products p', 'p.id = pod.product_id')
                   // ->join('pricelists pr', 'pr.id = p.pricelist_id')

                   ->join('main_product_details pd', 'pd.id = pod.product_id','left')
                   ->join('main_products p', 'p.id = pd.main_product_id','left')
                   ->join('main_pricelist_details prd', "prd.main_product_id = p.id", 'left')
                   ->join('main_pricelists pr', "pr.id = prd.main_pricelist_id", 'left')

                   ->join('units u', 'u.id = p.unit_id', 'left')
                   ->join('purchase_orders po', 'po.id = pod.purchase_order_id','left')
                   ->where('pod.id', $id)
                   ->first();
    }

    public function updateDetailStatus($id, $status)
    {
        $validStatuses = ['pending', 'partial', 'delivered', 'cancelled'];
        
        if (!in_array($status, $validStatuses)) {
            return false;
        }
        
        return $this->update($id, ['status' => $status]);
    }

    public function getDeliverySchedule($startDate = null, $endDate = null)
    {
        $builder = $this->builder()
                       ->select('pod.delivery_schedule,
                                COUNT(pod.id) as total_items,
                                SUM(pod.quantity) as total_quantity,
                                po.po_number,
                                p.name as product_name')
                       ->join('purchase_orders po', 'po.id = pod.purchase_order_id','left')
                       // ->join('products p', 'p.id = pod.product_id')
                       ->join('main_product_details pd', 'pd.id = pod.product_id','left')
                       ->join('main_products p', 'p.id = pd.main_product_id','left')
                       ->where('pod.delivery_schedule IS NOT NULL');
        
        if ($startDate && $endDate) {
            $builder->where('pod.delivery_schedule >=', $startDate)
                   ->where('pod.delivery_schedule <=', $endDate);
        }
        
        return $builder->groupBy('pod.delivery_schedule, po.po_number, p.name')
                      ->orderBy('pod.delivery_schedule', 'ASC')
                      ->get()
                      ->getResultArray();
    }

    public function getPendingDeliveries()
    {
        return $this->select('pod.*, 
                             p.name as product_name,
                             p.code as product_code,
                             po.po_number,
                             po.po_date')
                   // ->join('products p', 'p.id = pod.product_id')
                   ->join('main_product_details pd', 'pd.id = pod.product_id','left')
                   ->join('main_products p', 'p.id = pd.main_product_id','left')
                   ->join('purchase_orders po', 'po.id = pod.purchase_order_id','left')
                   ->where('pod.status', 'pending')
                   ->where('pod.delivery_schedule <=', date('Y-m-d'))
                   ->orderBy('pod.delivery_schedule', 'ASC')
                   ->findAll();
    }

    public function bulkUpdateStatus($detailIds, $status)
    {
        $validStatuses = ['pending', 'partial', 'delivered', 'cancelled'];
        
        if (!in_array($status, $validStatuses)) {
            return false;
        }
        
        return $this->builder()
                   ->whereIn('id', $detailIds)
                   ->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
    }
}