<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class TransactionServiceModel extends Model
{
    protected $table            = 'transaction_services';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code', 'date', 'vendor', 'subcon_id',
        'status', 'created_by', 'updated_by',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    public function getWithDetails(int $id): ?array
    {
        $row = $this->find($id);
        if (! $row) {
            return null;
        }

        $details = $this->db->table('transaction_service_details')
            ->where('transaction_service_id', $id)
            ->get()
            ->getResultArray();

        $row['details'] = $details;

        return $row;
    }
}
