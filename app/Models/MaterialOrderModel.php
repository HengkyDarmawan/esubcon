<?php

namespace App\Models;

use CodeIgniter\Model;

class MaterialOrderModel extends Model
{
    protected $table = 'material_orders';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    
    protected $allowedFields = [
        'order_number',
        'purchase_order_id',
        'supplier_name',
        'supplier_contact',
        'order_date',
        'expected_delivery',
        'status',
        'total_amount',
        'notes',
        'created_by',
        'approved_by',
        'approved_at'
    ];
    
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $validationRules = [
    ];
    
    protected $validationMessages = [
    ];
    
    protected $skipValidation = false;
    protected $cleanValidationRules = true;
    
    protected $allowCallbacks = true;
    protected $beforeInsert = ['generateOrderNumber'];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];
    
    protected function generateOrderNumber(array $data)
    {
        if (empty($data['data']['order_number'])) {
            $data['data']['order_number'] = 'MO-' . date('Ymd') . '-' . str_pad($this->getNextSequence(), 4, '0', STR_PAD_LEFT);
        }
        
        return $data;
    }
    
    protected function getNextSequence()
    {
        $today = date('Y-m-d');
        $count = $this->where('DATE(created_at)', $today)->countAllResults();
        return $count + 1;
    }
    
    public function getMaterialOrderWithDetails($id)
    {
        $order = $this->select('material_orders.*, purchase_orders.po_number, users.username as created_by_name')
                     ->join('purchase_orders', 'purchase_orders.id = material_orders.purchase_order_id', 'left')
                     ->join('users', 'users.id = material_orders.created_by', 'left')
                     ->find($id);
        
        if ($order) {
            $detailModel = new MaterialOrderDetailModel();
            $order['details'] = $detailModel->getDetailsByOrderId($id);
        }
        
        return $order;
    }
    
    public function getOrdersByPO($purchaseOrderId)
    {
        $today = date("Y-m-d");
        return $this->select("
            material_orders.*,
            mod.material_order_id,
            mod.product_id,
            mod.material_id,
            mod.quantity_needed,
            mod.quantity_ordered,
            mod.quantity_ordered2,
            mod.quantity_received,
            mod.total_price,
            mod.status,
            mod.unit_price,
            mod.unit1,
            mod.unit2,
            mod.notes,
            mod.notes_received,
            materials.name as material_name,
            materials.code as material_code,
            p.name as product_name,
            p.code as product_code,
            units.name as unit_name,
            COALESCE(material_transactions.price, prd.total_price, 0) as grand_total_price_per_pcs,
            material_transactions.price2,
            users.username
        ")
        ->join('material_order_details mod', 'material_orders.id = mod.material_order_id','left')
        ->join('users', 'users.id = material_orders.created_by','left')
        // ->join('products', 'products.id = mod.material_id')
        // ->join('pricelists', "pricelists.material_id = mod.material_id AND '$today' BETWEEN pricelists.start_date AND pricelists.end_date", 'left')

        ->join('main_product_details pd', 'pd.id = mod.material_id','left')
        ->join('main_products p', 'p.id = pd.main_product_id','left')
        ->join('main_pricelist_details prd', "prd.main_product_id = mod.material_id", 'left')
        ->join('main_pricelists pr', "pr.id = prd.main_pricelist_id AND '$today' BETWEEN pr.start_date AND pr.end_date", 'left')

        ->join('units', 'units.id = p.unit_id','left')
        ->join('materials', 'materials.id = mod.material_id','left')
        ->join('material_transactions', 'materials.id = material_transactions.material_id AND material_transactions.transaction_id = '.$purchaseOrderId, 'left')
        ->where('material_orders.purchase_order_id', $purchaseOrderId)
        ->orderBy('materials.id', 'ASC')
        ->findAll();
    }
    
    public function getMaterialOrderStats()
    {
        return [
            'total' => $this->countAll(),
            'pending' => $this->where('status', 'pending')->countAllResults(),
            'ordered' => $this->where('status', 'ordered')->countAllResults(),
            'delivered' => $this->where('status', 'delivered')->countAllResults(),
            'cancelled' => $this->where('status', 'cancelled')->countAllResults(),
        ];
    }
    
    public function updateStatus($id, $status, $approvedBy = null)
    {
        $data = ['status' => $status];
        
        if ($status === 'ordered' && $approvedBy) {
            $data['approved_by'] = $approvedBy;
            $data['approved_at'] = date('Y-m-d H:i:s');
        }
        
        return $this->update($id, $data);
    }
}