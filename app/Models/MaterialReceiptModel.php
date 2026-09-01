<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Support\ServiceFactory;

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
    
    /**
     * Nomor dokumen diserahkan ke DocumentCodeService (§62, §72).
     *
     * Isi lama method ini menghasilkan nomor dengan membaca baris terakhir
     * (atau menghitung baris hari ini) lalu menambah satu — dua request
     * bersamaan menerima nomor yang sama. Lihat temuan audit H-01.
     *
     * @see \App\Services\DocumentCodeService::next()
     */
    protected function generateReceiptNumber(array $data)
    {
        if (empty($data['data']['receipt_number'])) {
            $data['data']['receipt_number'] = ServiceFactory::documentCodeService()->next('material_receipt');
        }

        return $data;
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