<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Support\ServiceFactory;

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

    /**
     * Nomor dokumen diserahkan ke DocumentCodeService (§62, §72).
     *
     * Isi lama method ini menghasilkan nomor dengan membaca baris terakhir
     * (atau menghitung baris hari ini) lalu menambah satu — dua request
     * bersamaan menerima nomor yang sama. Lihat temuan audit H-01.
     *
     * @see \App\Services\DocumentCodeService::next()
     */
    protected function generatePONumber(array $data)
    {
        if (empty($data['data']['po_number'])) {
            $data['data']['po_number'] = ServiceFactory::documentCodeService()->next('purchase_order');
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

    /*
     * `getPOWithDetails()` DIHAPUS.
     *
     * Ia menghitung `(pod.quantity * prd.total_price) as total_price` — perkalian
     * mentah tanpa konversi satuan (§12) — dan tidak dipanggil satu tempat pun.
     * Yang membuatnya layak dibuang bukan sekadar tidak terpakai, melainkan
     * bentuknya yang meyakinkan: ia menyusun `details` lengkap dengan
     * `unit_price` dan `total_price`, sehingga siapa pun yang menemukannya akan
     * mengira nilainya siap dipakai. Subtotal yang benar dihitung
     * `PricingService` lewat `material_order_details`.
     */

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