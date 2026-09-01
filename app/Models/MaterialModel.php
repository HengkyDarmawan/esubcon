<?php

namespace App\Models;

use CodeIgniter\Model;

class MaterialModel extends Model
{
    protected $table            = 'materials';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['subcon_id', 'code', 'name', 'quantity', 'unit_id', 'qty_temporary', 'base_unit_id', 'display_unit_id'];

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
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    protected function generateCode(array $data)
    {
        if (! isset($data['data']['code']) || empty($data['data']['code'])) {
            $last = $this->orderBy('id', 'DESC')->first();

            if ($last) {
                $lastCode = $last['code'];
                $number = (int) substr($lastCode, 2);
                $newCode = 'MT' . str_pad($number + 1, 6, '0', STR_PAD_LEFT);
            } else {
                $newCode = 'MT000001';
            }
            // echo json_encode($newCode);die;

            $data['data']['code'] = $newCode;
        }

        return $data;
    }
}
