<?php

namespace App\Models;

use CodeIgniter\Model;

class MaterialReceiptModel extends Model
{
    protected $table = 'material_receipts';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    
    protected $allowedFields = [
        'receipt_number',
        'material_order_id',
        'receipt_date',
        'received_by',
        'status',
        'notes'
    ];
    
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $validationRules = [
    ];
    
    protected $skipValidation = false;
    protected $cleanValidationRules = true;
    
    protected $allowCallbacks = true;
    protected $beforeInsert = ['generateReceiptNumber'];
    
    protected function generateReceiptNumber(array $data)
    {
        if (empty($data['data']['receipt_number'])) {
            $data['data']['receipt_number'] = 'MR-' . date('Ymd') . '-' . str_pad($this->getNextSequence(), 4, '0', STR_PAD_LEFT);
        }
        
        return $data;
    }
    
    protected function getNextSequence()
    {
        $today = date('Y-m-d');
        $count = $this->where('DATE(created_at)', $today)->countAllResults();
        return $count + 1;
    }
    
    public function getReceiptWithDetails($id)
    {
        $receipt = $this->select('material_receipts.*, material_orders.order_number, users.username as received_by_name')
                       ->join('material_orders', 'material_orders.id = material_receipts.material_order_id')
                       ->join('users', 'users.id = material_receipts.received_by', 'left')
                       ->find($id);
        
        if ($receipt) {
            $detailModel = new MaterialReceiptDetailModel();
            $receipt['details'] = $detailModel->getDetailsByReceiptId($id);
        }
        
        return $receipt;
    }
    
    public function getReceiptsByOrder($materialOrderId)
    {
        return $this->where('material_order_id', $materialOrderId)
                   ->orderBy('created_at', 'DESC')
                   ->findAll();
    }
}