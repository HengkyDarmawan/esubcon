<?php

namespace App\Models;

use CodeIgniter\Model;

class ReturDetailModel extends Model
{
    protected $table            = 'retur_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'retur_id',
        'transaction_id',
        'main_product_id',
        'unit_id',
        'qty',
        'qty_received',
        'condition_out',
        'condition_in',
        'reason',
        'fg_rejection_id',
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
        'retur_id' => 'required|integer',
        'qty' => 'required|decimal|greater_than[0]'
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['checkReturStatus'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = ['checkReturStatus'];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = ['checkReturStatus'];
    protected $afterDelete    = [];

    protected function checkReturStatus(array $data)
    {
        $returId = null;
        
        if (isset($data['data']['retur_id'])) {
            $returId = $data['data']['retur_id'];
        } elseif (isset($data['id'])) {
            $detail = $this->find($data['id'][0] ?? $data['id']);
            if ($detail) {
                $returId = $detail['retur_id'];
            }
        }

        if ($returId) {
            $returModel = new ReturModel();
            $retur = $returModel->find($returId);

            if ($retur && $retur['status'] === 'confirm') {
                throw new \Exception('Tidak dapat mengubah detail. Retur sudah dikonfirmasi.');
            }
        }

        return $data;
    }

    public function deleteByReturId($returId)
    {
        return $this->where('retur_id', $returId)->delete();
    }
}