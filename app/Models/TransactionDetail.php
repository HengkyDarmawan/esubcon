<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionDetail extends Model
{
    protected $table            = 'transaction_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'transaction_id',
        'code',
        'qty',
        'description',
        'total',
        'balance',
        'created_by',
        'updated_by',
        'product_id',
        'product_code',
        'product_name',
        'detail',
        'qty_available',
        'straight_cut',
        'fix_main_bom_id',
        'fix_main_pricelist_detail_id',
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
        $today = date("Y-m-d");
        return $this->from('purchase_order_details pod')
                    ->select('pod.*, 
                             p.name as product_name,
                             p.code as product_code,
                             COALESCE(prd.total_price, 0) as product_price,
                             u.name as product_unit,
                             u.name as unit_name,
                             (pod.quantity * prd.total_price) as line_total')
                   ->join('main_product_details pd', 'pd.id = pod.product_id','left')
                   ->join('main_products p', 'p.id = pd.main_product_id','left')
                   ->join('main_pricelist_details prd', "prd.main_product_id = p.id", 'left')
                   ->join('main_pricelists pr', "pr.id = prd.main_pricelist_id AND '$today' BETWEEN pr.start_date AND pr.end_date", 'left')
                   ->join('units u', 'u.id = p.unit_id', 'left')
                   ->where('pod.purchase_order_id', $purchaseOrderId)
                   ->orderBy('pod.id', 'ASC')
                   ->findAll();
    }
}