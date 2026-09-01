<?php

namespace App\Models;

use CodeIgniter\Model;

class PricelistModel extends Model
{
    protected $table            = 'pricelists';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['price', 'start_date', 'end_date', 'code', 'subcon_id' , 'code_compd', 'berat_bahan_pcs', 'harga_material_pcs_incld_waste_5', 'harga_proses_pcs', 'harga_check', 'harga_pack', 'harga_reject', 'oh_cost', 'total_price_per_pcs', 'grand_total_price_per_pcs', 'product_id', 'material_id', 'service_id', 'pricing_unit_id', 'berat_unit_id', 'compound_unit_id'];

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
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    protected function generateCode(array $data)
    {
        if (! isset($data['data']['code_compd']) || empty($data['data']['code_compd'])) {
            $last = $this->orderBy('id', 'DESC')->first();

            if ($last) {
                $lastCode = $last['code_compd'];
                $number = (int) substr($lastCode, 2);
                $newCode = 'PR' . str_pad($number + 1, 6, '0', STR_PAD_LEFT);
            } else {
                $newCode = 'PR000001';
            }
            // echo json_encode($newCode);die;

            $data['data']['code_compd'] = $newCode;
        }

        return $data;
    }
}
