<?php

namespace App\Models;

use CodeIgniter\Model;

class MaterialOrderDetailModel extends Model
{
    protected $table = 'material_order_details';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    
    protected $allowedFields = [
        'material_order_id',
        'material_id',
        'product_id',
        'quantity_needed',
        'quantity_ordered',
        'quantity_received',
        'unit_price',
        'total_price',
        'status',
        'notes',
        'notes_received',
        'unit1',
        'unit2',
        'quantity_ordered2',
        'is_manual',
        'is_others_material',
        'material_name',
        'fg_ordered_qty',
        'bom_per_fg',
        'unit_stock',

        // Snapshot komersial (§14, §82) — diisi PricingService.
        'transaction_unit_id',
        'base_qty',
        'base_unit_id',
        'conversion_factor_snapshot',
        'pricing_qty',
        'pricing_unit_id',
        'unit_price_snapshot',
        'priced_on',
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

    /**
     * Callback `calculateTotal` DIHAPUS (temuan audit C-01).
     *
     * Isinya dulu:
     *
     *     $data['data']['total_price'] = $data['data']['quantity_ordered']
     *                                  * $data['data']['unit_price'];
     *
     * `quantity_ordered` berada dalam satuan TRANSAKSI (`unit1`), sedangkan
     * `unit_price` dalam satuan HARGA. Mengalikan keduanya langsung membuat
     * pesanan 500 GRAM dengan harga Rp20.000/KG bernilai Rp10.000.000, bukan
     * Rp10.000 (§130) — dan angka itu dipakai untuk settlement (§27).
     *
     * Nilai komersial kini dihitung eksplisit oleh PricingService lalu
     * diserahkan ke model sebagai data biasa. Perhitungan uang tidak boleh
     * menjadi efek samping tersembunyi di dalam model (§83).
     *
     * @see \App\Services\PricingService::quote()
     */
    protected $beforeInsert = [];
    protected $beforeUpdate = [];
    
    public function getDetailsByOrderId($orderId)
    {
        return $this->select("
                        material_order_details.*, 
                        p1.name as material_name, 
                        p1.code as material_code, 
                        units.name as unit, 
                        p2.name as product_name, 
                        p2.code as product_code")

                   // ->join('materials', 'materials.id = material_order_details.material_id')
                   // ->join('products', 'products.id = material_order_details.product_id', 'left')

                   ->join('main_product_details pd1', 'pd1.id = material_order_details.material_id','left')
                   ->join('main_products p1', 'p1.id = pd1.main_product_id','left')
                   ->join('main_product_details pd2', 'pd2.id = material_order_details.product_id','left')
                   ->join('main_products p2', 'p2.id = pd2.main_product_id','left')

                   ->join('units', 'units.id = p1.unit_id', 'left')
                   ->where('material_order_id', $orderId)
                    ->orderBy('p1.id', 'ASC')
                   ->findAll();
    }
    
    /**
     * Tambah qty_received dalam base unit (stock unit).
     * Parameter $quantityReceivedInBaseUnit harus sudah dikonversi ke base unit oleh caller
     * sebelum dipanggil — jangan pass angka dalam delivery/display unit langsung.
     * Perbandingan pakai quantity_needed (base unit) bukan quantity_ordered agar satuan konsisten.
     */
    public function updateReceived($id, float $quantityReceivedInBaseUnit): bool
    {
        $detail = $this->find($id);
        if (! $detail) {
            return false;
        }

        $newReceived = (float) $detail['quantity_received'] + $quantityReceivedInBaseUnit;
        $ceiling     = (float) $detail['quantity_needed'];

        $status      = $newReceived >= $ceiling ? 'completed' : 'partial';
        $newReceived = min($newReceived, $ceiling);

        return (bool) $this->update($id, [
            'quantity_received' => $newReceived,
            'status'            => $status,
        ]);
    }
    
    public function getMaterialNeedsByPO($transactionId)
    {
        $bomModel = new BomModel();
        $productModel = new ProductModel();
        $transactionDetailModel = new transactionDetail();
        
        
        $poDetails = $transactionDetailModel->where('transaction_id', $transactionId)->findAll();
        $materialNeeds = [];
        
        foreach ($poDetails as $poDetail) {
            $product = $productModel->find($poDetail['product_id']);
            
            
            if ($product['quantity'] < $poDetail['qty']) {
                $shortage = $poDetail['qty'] - $product['quantity'];
                
                
                $bomItems = $bomModel->where('product_id', $poDetail['product_id'])->findAll();
                
                foreach ($bomItems as $bomItem) {
                    $materialNeeded = $bomItem['material_quantity'] * $shortage;
                    
                    if (isset($materialNeeds[$bomItem['material_id']])) {
                        $materialNeeds[$bomItem['material_id']]['quantity_needed'] += $materialNeeded;
                    } else {
                        $materialNeeds[$bomItem['material_id']] = [
                            'material_id' => $bomItem['material_id'],
                            'product_id' => $poDetail['product_id'],
                            'quantity_needed' => $materialNeeded,
                            'quantity_ordered' => $materialNeeded 
                        ];
                    }
                }
            }
        }
        
        return $materialNeeds;
    }
}