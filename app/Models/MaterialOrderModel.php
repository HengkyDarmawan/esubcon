<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Support\ServiceFactory;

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
    
    /**
     * Nomor dokumen diserahkan ke DocumentCodeService (§62, §72).
     *
     * Isi lama method ini menghasilkan nomor dengan membaca baris terakhir
     * (atau menghitung baris hari ini) lalu menambah satu — dua request
     * bersamaan menerima nomor yang sama. Lihat temuan audit H-01.
     *
     * @see \App\Services\DocumentCodeService::next()
     */
    protected function generateOrderNumber(array $data)
    {
        if (empty($data['data']['order_number'])) {
            $data['data']['order_number'] = ServiceFactory::documentCodeService()->next('material_order');
        }

        return $data;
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
            WHERE mt.material_id = mo_det.material_id AND mt.transaction_id = $poId
            ORDER BY mt.id DESC LIMIT 1)";
        $mtPrice2Subquery = "(SELECT mt.price2 FROM material_transactions mt
            WHERE mt.material_id = mo_det.material_id AND mt.transaction_id = $poId
            ORDER BY mt.id DESC LIMIT 1)";
        $rows = $this->select("
            material_orders.*,
            mo_det.id as mod_id,
            mo_det.material_order_id,
            mo_det.product_id,
            mo_det.material_id,
            mo_det.quantity_needed,
            mo_det.quantity_ordered,
            mo_det.quantity_ordered2,
            mo_det.quantity_received,
            mo_det.total_price,
            mo_det.status,
            mo_det.unit_price,
            mo_det.unit1,
            mo_det.unit2,
            mo_det.notes,
            mo_det.notes_received,
            mo_det.is_manual,
            mo_det.is_others_material,
            mo_det.fg_ordered_qty,
            mo_det.bom_per_fg,
            mo_det.pricing_qty,
            mo_det.pricing_unit_id,
            mo_det.unit_price_snapshot,
            mo_det.priced_on,
            pricing_unit.name as pricing_unit_name,
            COALESCE(p.name, mo_det.material_name) as material_name,
            p.code as material_code,
            COALESCE(fgp.name, mo_det.material_name) as product_name,
            fgp.code as product_code,
            units.name as unit_name,
            COALESCE($mtPriceSubquery, $priceSubquery, 0) as grand_total_price_per_pcs,
            $mtPrice2Subquery as price2,
            users.username
        ")
        ->join('material_order_details mo_det', 'material_orders.id = mo_det.material_order_id','left')
        ->join('users', 'users.id = material_orders.created_by','left')
        ->join('main_product_details pd', 'pd.id = mo_det.material_id','left')
        ->join('main_products p', 'p.id = pd.main_product_id','left')
        ->join('main_products fgp', 'fgp.id = mo_det.product_id','left')
        ->join('units', 'units.id = p.unit_id','left')
        // §14/§143: satuan harga yang TERSIMPAN di baris, bukan yang berlaku
        // sekarang — supaya dokumen lama tetap terbaca sebagaimana diterbitkan.
        ->join('units pricing_unit', 'pricing_unit.id = mo_det.pricing_unit_id','left')
        ->where('material_orders.purchase_order_id', $poId)
        ->orderBy('mo_det.id', 'ASC')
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