<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Support\ServiceFactory;

class ReturModel extends Model
{
    protected $table            = 'returs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code',
        'date',
        'transaction_id',
        'delivery_product_id',
        'retur_type',
        'status',
        'notes',
        'created_by',
        'approved_by'
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules = [
        'date' => 'required|valid_date',
        'retur_type' => 'required|in_list[transaction,delivery]',
        'status' => 'permit_empty|in_list[pending,approved,confirmed]',
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['generateCode'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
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
    protected function generateCode(array $data)
    {
        if (empty($data['data']['code'])) {
            $data['data']['code'] = ServiceFactory::documentCodeService()->next('retur');
        }

        return $data;
    }

    public function getWithDetails($id)
    {
        $retur = $this->select('returs.*, 
                transactions.code as transaction_code,
                transactions.name_sj as transaction_name,
                delivery_products.code as delivery_code,
                subcons.name as subcon_name,
                users1.username as created_by_name,
                users2.username as approved_by_name')
            ->join('transactions', 'transactions.id = returs.transaction_id', 'left')
            ->join('delivery_products', 'delivery_products.id = returs.delivery_product_id', 'left')
            ->join('transactions t2', 't2.id = delivery_products.transaction_id', 'left')
            ->join('subcons', 'subcons.id = COALESCE(transactions.subcon_id, t2.subcon_id)', 'left')
            ->join('users users1', 'users1.id = returs.created_by', 'left')
            ->join('users users2', 'users2.id = returs.approved_by', 'left')
            ->where('returs.id', $id)
            ->first();

        if (!$retur) {
            return null;
        }

        $db = \Config\Database::connect();
        
        if ($retur['retur_type'] === 'transaction') {
            $details = $db->table('retur_details')
                ->select('retur_details.*, 
                    main_products.code as material_code,
                    main_products.name as material_name,
                    units.name as unit_name')
                ->join('main_products', 'main_products.id = retur_details.material_id', 'left')
                ->join('units', 'units.id = main_products.unit_id', 'left')
                ->where('retur_id', $id)
                ->get()
                ->getResultArray();
        } else {
            $details = $db->table('retur_details')
                ->select('retur_details.*, 
                    main_products.code as product_code,
                    main_products.name as product_name,
                    units.name as unit_name')
                ->join('main_products', 'main_products.id = retur_details.product_id', 'left')
                ->join('units', 'units.id = main_products.unit_id', 'left')
                ->where('retur_id', $id)
                ->get()
                ->getResultArray();
        }

        $retur['details'] = $details;

        return $retur;
    }

    public function getList($filters = [])
    {
        $builder = $this->select('returs.*, 
                transactions.code as transaction_code,
                delivery_products.code as delivery_code,
                subcons.name as subcon_name,
                users.username as created_by_name')
            ->join('transactions', 'transactions.id = returs.transaction_id', 'left')
            ->join('delivery_products', 'delivery_products.id = returs.delivery_product_id', 'left')
            ->join('transactions t2', 't2.id = delivery_products.transaction_id', 'left')
            ->join('subcons', 'subcons.id = COALESCE(transactions.subcon_id, t2.subcon_id)', 'left')
            ->join('users', 'users.id = returs.created_by', 'left');

        if (isset($filters['retur_type']) && !empty($filters['retur_type'])) {
            $builder->where('returs.retur_type', $filters['retur_type']);
        }

        if (isset($filters['status']) && !empty($filters['status'])) {
            $builder->where('returs.status', $filters['status']);
        }

        if (isset($filters['transaction_id']) && !empty($filters['transaction_id'])) {
            if ($filters['retur_type'] === 'delivery') {
                $builder->where('delivery_products.transaction_id', $filters['transaction_id']);
            } else {
                $builder->where('returs.transaction_id', $filters['transaction_id']);
            }
        }

        if (isset($filters['date_from']) && !empty($filters['date_from'])) {
            $builder->where('returs.date >=', $filters['date_from']);
        }

        if (isset($filters['date_to']) && !empty($filters['date_to'])) {
            $builder->where('returs.date <=', $filters['date_to']);
        }

        if (isset($filters['search']) && !empty($filters['search'])) {
            $builder->groupStart()
                ->like('returs.code', $filters['search'])
                ->orLike('transactions.code', $filters['search'])
                ->orLike('delivery_products.code', $filters['search'])
                ->groupEnd();
        }

        return $builder->orderBy('returs.id', 'DESC');
    }

    public function confirmRetur($id)
    {
        $retur = $this->getWithDetails($id);

        if (!$retur) {
            return [
                'success' => false,
                'message' => 'Retur tidak ditemukan'
            ];
        }

        if ($retur['status'] === 'confirmed' || $retur['status'] === 'approved') {
            return [
                'success' => false,
                'message' => 'Retur sudah di-confirm sebelumnya'
            ];
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->update($id, [
                'status' => 'confirmed',
                'approved_by' => session()->get('user_id')
            ]);

            if ($retur['retur_type'] === 'transaction') {
                $materialModel = new MainProductModel();
                foreach ($retur['details'] as $detail) {
                    if ($detail['material_id']) {
                        $material = $materialModel->find($detail['material_id']);
                        if ($material) {
                            $newQty = $material['quantity'] + $detail['qty'];
                            $materialModel->update($detail['material_id'], [
                                'quantity' => $newQty
                            ]);
                        }
                    }
                }
            } else {
                $mainProductModel = new MainProductModel();
                $subconModel = new SubconModel();
                
                $mainSubcon = $subconModel->getMain();
                
                foreach ($retur['details'] as $detail) {
                    if ($detail['product_id']) {
                        $product = $mainProductModel
                        ->select("
                            main_products.*,
                            main_product_details.quantity
                        ")
                        ->join('main_product_details', 'main_product_details.main_product_id = main_products.id','left')
                        ->where('main_product_details.id',$detail['product_id'])
                        ->where('main_product_details.subcon_id', $mainSubcon['id'])
                        ->first();

                        if ($product) {
                            $newQty = $product['quantity'] + $detail['qty'];
                            $mainProductModel->update($detail['product_id'], [
                                'quantity' => max(0, $newQty)
                            ]);
                            
                            if ($mainSubcon) {
                                $mainProduct = $mainProductModel
                                    ->select("
                                        main_products.*,
                                        main_product_details.quantity
                                    ")
                                    ->join('main_product_details', 'main_product_details.main_product_id = main_products.id','left')
                                    ->where('code', $product['code'])
                                    ->where('subcon_id', $mainSubcon['id'])
                                    ->where('unit_id', $detail['unit_id'])
                                    ->first();
                                
                                if ($mainProduct) {
                                    $newMainQty = $mainProduct['quantity'] - $detail['qty'];
                                    $mainProductModel->update($mainProduct['id'], [
                                        'quantity' => $newMainQty
                                    ]);
                                } else {
                                    $mainProductModel->insert([
                                        'subcon_id' => $mainSubcon['id'],
                                        'code' => $product['code'],
                                        'name' => $product['name'],
                                        'unit_id' => $detail['unit_id'],
                                        'is_active' => true,
                                        'quantity' => -$detail['qty'],
                                    ]);
                                }
                            }
                        }
                    }
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return [
                    'success' => false,
                    'message' => 'Gagal confirm retur'
                ];
            }

            return [
                'success' => true,
                'message' => 'Retur berhasil di-confirm'
            ];

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Error confirm retur (id: ' . $id . '): ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    public function approveRetur($id)
    {
        $retur = $this->getWithDetails($id);

        if (!$retur) {
            return [
                'success' => false,
                'message' => 'Retur tidak ditemukan'
            ];
        }

        if ($retur['status'] === 'approved') {
            return [
                'success' => false,
                'message' => 'Retur sudah di-approve sebelumnya'
            ];
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $this->update($id, [
                'status' => 'approved',
                'approved_by' => session()->get('user_id')
            ]);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return [
                    'success' => false,
                    'message' => 'Gagal approve retur'
                ];
            }

            return [
                'success' => true,
                'message' => 'Retur berhasil di-approve'
            ];

        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Error approving retur (id: ' . $id . '): ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
}