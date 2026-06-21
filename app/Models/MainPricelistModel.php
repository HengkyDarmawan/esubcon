<?php

namespace App\Models;

use CodeIgniter\Model;

class MainPricelistModel extends Model
{
    protected $table            = 'main_pricelists';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'number',
        'subcon_id',
        'start_date',
        'end_date',
        'status',
        'created_at',
        'created_by',
        'updated_at',
        'updated_by',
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
    protected $deletedField  = '';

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

    /**
     * Aturan bisnis: untuk subcon yang sama, hanya boleh 1 pricelist header aktif.
     * Saat pricelist baru diaktifkan, nonaktifkan header lain milik subcon yang sama.
     * Cascade status ke main_pricelist_details.
     */
    public function deactivateBySubcon(int $subconId, int $exceptId): void
    {
        $dupes = $this->builder()
            ->select('id')
            ->where('subcon_id', $subconId)
            ->where('id !=', $exceptId)
            ->where('status', 1)
            ->get()->getResultArray();

        if (empty($dupes)) {
            return;
        }

        $ids = array_column($dupes, 'id');

        $this->builder()->whereIn('id', $ids)->update(['status' => 0]);
        $this->db->table('main_pricelist_details')
            ->whereIn('main_pricelist_id', $ids)
            ->update(['status' => 0]);
    }
}
