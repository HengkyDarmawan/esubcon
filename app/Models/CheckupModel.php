<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckupModel extends Model
{
    protected $table            = 'checkups';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'date_fix',
        'date_use',
        'employee_id',
        'machine_id',
        'transaction_id',
        'product_id',
        'total_production',
        'total_ok1',
        'total_ok2',
        'total_ok3',
        'total_ng1',
        'total_ng2',
        'total_ng3',
        'note1',
        'note2',
        'note3',
        'confirm1_by',
        'confirm2_by',
        'confirm3_by',
        'confirm1_at',
        'confirm2_at',
        'confirm3_at',
        'created_at',
        'updated_at',
        'status',
        'employee_id2',
        'employee_id3',
        'lot_produksi',
        'lot_compound',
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
}
