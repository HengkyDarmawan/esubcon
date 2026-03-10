<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseOrder extends Model
{
    protected $table            = 'purchase_orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'po_number',
        'pr_number',
        'po_date',
        'delivery_date',
        'delivery_address',
        'payment_terms',
        'subtotal',
        'tax_amount',
        'tax_percentage',
        'total_amount',
        'currency',
        'status',
        'buyer_name',
        'buyer_detail',
        'is_draft',
        'notes'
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
    protected $beforeInsert   = ['generatePONumber'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = ['calculateTotals'];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    protected function generatePONumber(array $data)
    {
        if (empty($data['data']['po_number'])) {
            $year = date('Y');
            $month = date('m');
            
            $lastPO = $this->select('po_number')
                          ->like('po_number', "PO-{$year}{$month}", 'after')
                          ->orderBy('id', 'DESC')
                          ->first();
            
            if ($lastPO) {
                $lastNumber = (int)substr($lastPO['po_number'], -4);
                $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            } else {
                $newNumber = '0001';
            }
            
            $data['data']['po_number'] = "PO-{$year}{$month}-{$newNumber}";
        }
        
        return $data;
    }

    protected function calculateTotals(array $data)
    {
        if (isset($data['id'])) {
            $poId = is_array($data['id']) ? $data['id'][0] : $data['id'];
            
            $details = $this->db->table('purchase_order_details pod')
                               ->join('products p', 'p.id = pod.product_id')
                               ->join('pricelists pr', 'pr.id = p.pricelist_id')
                               ->where('pod.purchase_order_id', $poId)
                               ->select('pod.quantity, pr.price')
                               ->get()
                               ->getResultArray();
            
            $subtotal = 0;
            foreach ($details as $detail) {
                $subtotal += $detail['quantity'] * $detail['price'];
            }
            
            $taxPercentage = $data['data']['tax_percentage'] ?? 11.00;
            $taxAmount = $subtotal * ($taxPercentage / 100);
            $totalAmount = $subtotal + $taxAmount;
            
            $data['data']['subtotal'] = $subtotal;
            $data['data']['tax_amount'] = $taxAmount;
            $data['data']['total_amount'] = $totalAmount;
        }
        
        return $data;
    }

    public function getPOWithDetails($id)
    {
        $today = date("Y-m-d");
        $builder = $this->db->table('purchase_orders po')
            ->select('po.*,
                    pod.id as detail_id,
                    pod.quantity,
                    pod.delivery_schedule,
                    pod.status as detail_status,
                    p.name as product_name,
                    p.code as product_code,
                    prd.total_price as unit_price,
                    (pod.quantity * prd.total_price) as total_price,
                    u.name as unit_name')
            ->join('purchase_order_details pod', 'pod.purchase_order_id = po.id', 'left')
            // ->join('products p', 'p.id = pod.product_id', 'left')
            // ->join('pricelists pr', 'pr.id = p.pricelist_id', 'left')

           ->join('main_product_details pd', 'pd.id = pod.product_id','left')
           ->join('main_products p', 'p.id = pd.main_product_id','left')
           ->join('main_pricelist_details prd', "prd.main_product_id = p.id", 'left')
           ->join('main_pricelists pr', "pr.id = prd.main_pricelist_id AND '$today' BETWEEN pr.start_date AND pr.end_date", 'left')
                   
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->where('po.id', $id);

        $rows = $builder->get()->getResultArray();

        if (empty($rows)) {
            return null;
        }

        $transaction = $rows[0];

        $transaction['details'] = array_map(function ($row) {
            return [
                'detail_id'        => $row['detail_id'],
                'product_code'     => $row['product_code'],
                'product_name'     => $row['product_name'],
                'unit_name'        => $row['unit_name'],
                'quantity'         => $row['quantity'],
                'delivery_schedule'=> $row['delivery_schedule'],
                'unit_price'       => $row['unit_price'],
                'total_price'      => $row['total_price'],
                'status'           => $row['detail_status'],
            ];
        }, $rows);

        return $transaction;
    }

    public function getPOStats($startDate = null, $endDate = null)
    {
        $builder = $this->builder();
        
        if ($startDate && $endDate) {
            $builder->where('po_date >=', $startDate)
                   ->where('po_date <=', $endDate);
        }
        
        return [
            'total_pos' => $builder->countAllResults(false),
            'draft_pos' => $builder->where('status', 'draft')->countAllResults(false),
            'pending_pos' => $builder->where('status', 'pending')->countAllResults(false),
            'approved_pos' => $builder->where('status', 'approved')->countAllResults(false),
            'completed_pos' => $builder->where('status', 'completed')->countAllResults(false),
            'total_amount' => $builder->selectSum('total_amount')->get()->getRow()->total_amount ?? 0
        ];
    }

    public function updateStatus($id, $status)
    {
        $validStatuses = ['draft', 'pending', 'cancelled', 'check_stock', 'delivery_item_to_subcon', 'item_accepted_subcon', 'process_production', 'delivery', 'accept_delivery', 'completed'];
        
        if (!in_array($status, $validStatuses)) {
            return false;
        }
        
        return $this->update($id, [
            'status' => $status,
            'is_draft' => $status === 'draft'
        ]);
    }
}