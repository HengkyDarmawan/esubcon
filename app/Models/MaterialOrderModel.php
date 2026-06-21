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
        $today      = date("Y-m-d");
        $poId       = (int) $purchaseOrderId;
        $subconExpr = '(SELECT subcon_id FROM transactions WHERE id = '.$poId.')';
        // Subquery untuk harga — mencegah duplikat baris akibat JOIN ke pricelist_details
        // yang bisa menghasilkan N baris per material_order_detail jika ada >1 pricelist detail aktif.
        $priceSubquery = "(SELECT prd2.total_price
            FROM main_pricelists pr2
            JOIN main_pricelist_details prd2
                ON prd2.main_pricelist_id = pr2.id
               AND prd2.main_product_id   = pd.main_product_id
               AND prd2.status = 1
            WHERE pr2.status = 1
              AND pr2.subcon_id = $subconExpr
              AND '$today' BETWEEN pr2.start_date AND pr2.end_date
            ORDER BY pr2.end_date ASC
            LIMIT 1)";
        // Harga dari material_transactions diambil via subquery (bukan JOIN) agar JOIN tidak
        // menggandakan baris saat ada >1 material_transactions untuk material_id yang sama
        // pada transaksi yang sama — penyebab duplikasi baris di tampilan material.php.
        $mtPriceSubquery  = "(SELECT mt.price  FROM material_transactions mt
            WHERE mt.material_id = mod.material_id AND mt.transaction_id = $poId
            ORDER BY mt.id DESC LIMIT 1)";
        $mtPrice2Subquery = "(SELECT mt.price2 FROM material_transactions mt
            WHERE mt.material_id = mod.material_id AND mt.transaction_id = $poId
            ORDER BY mt.id DESC LIMIT 1)";
        $rows = $this->select("
            material_orders.*,
            mod.id as mod_id,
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
            mod.is_manual,
            mod.is_others_material,
            mod.fg_ordered_qty,
            mod.bom_per_fg,
            COALESCE(p.name, mod.material_name) as material_name,
            p.code as material_code,
            COALESCE(fgp.name, mod.material_name) as product_name,
            fgp.code as product_code,
            units.name as unit_name,
            COALESCE($mtPriceSubquery, $priceSubquery, 0) as grand_total_price_per_pcs,
            $mtPrice2Subquery as price2,
            users.username
        ")
        ->join('material_order_details mod', 'material_orders.id = mod.material_order_id','left')
        ->join('users', 'users.id = material_orders.created_by','left')
        ->join('main_product_details pd', 'pd.id = mod.material_id','left')
        ->join('main_products p', 'p.id = pd.main_product_id','left')
        ->join('main_products fgp', 'fgp.id = mod.product_id','left')
        ->join('units', 'units.id = p.unit_id','left')
        ->where('material_orders.purchase_order_id', $poId)
        ->orderBy('mod.id', 'ASC')
        ->findAll();

        // Sabuk pengaman: dedup by mod_id seandainya ada JOIN tak terduga yang menggandakan baris.
        $seen = [];
        $out  = [];
        foreach ($rows as $r) {
            $mid = $r['mod_id'] ?? null;
            if ($mid !== null) {
                if (isset($seen[$mid])) {
                    continue;
                }
                $seen[$mid] = true;
            }
            $out[] = $r;
        }

        return $out;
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