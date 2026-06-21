<?php

namespace App\Models;

use CodeIgniter\Model;

class MainBomModel extends Model
{
    protected $table            = 'main_boms';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['main_product_id','code','subcon_id','price','note','date','expired_date','created_by','updated_by','status'];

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
     * Aturan bisnis: untuk (main_product_id + subcon_id) yang sama, hanya boleh 1 BOM aktif.
     * Saat BOM baru diaktifkan, nonaktifkan BOM lain (status '0') yang produk+subcon-nya sama.
     * Beda subcon = tidak terpengaruh. Cascade status ke main_bom_details.
     */
    public function deactivateDuplicates(int $mainProductId, int $subconId, int $exceptId): void
    {
        $dupes = $this->builder()
            ->select('id')
            ->where('main_product_id', $mainProductId)
            ->where('subcon_id', $subconId)
            ->where('id !=', $exceptId)
            ->where('status', '1')
            ->get()->getResultArray();

        if (empty($dupes)) {
            return;
        }

        $ids = array_column($dupes, 'id');

        $this->builder()->whereIn('id', $ids)->update(['status' => '0']);
        $this->db->table('main_bom_details')->whereIn('main_bom_id', $ids)->update(['status' => '0']);
    }
}
