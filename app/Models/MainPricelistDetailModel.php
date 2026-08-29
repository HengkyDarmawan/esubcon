<?php

namespace App\Models;

use CodeIgniter\Model;

class MainPricelistDetailModel extends Model
{
    protected $table            = 'main_pricelist_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'main_pricelist_id',
        'main_product_id',
        'compound_price',
        'berat_bahan',
        'berat_unit_id',
        'pricing_unit_id',
        'harga_material',
        'harga_proses',
        'harga_check',
        'harga_pack',
        'harga_reject',
        'harga_oh_cost',
        'total_price',
        'grand_total_price',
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
     * Aturan bisnis: untuk (main_product_id + subcon) yang sama, hanya boleh 1 harga aktif.
     * Subcon disimpan di header (main_pricelists.subcon_id), jadi join ke header.
     * Saat detail baru diaktifkan, nonaktifkan detail produk yang sama di pricelist lain
     * milik subcon yang sama. Beda subcon = tidak terpengaruh.
     */
    public function deactivateDuplicateForSubcon(int $mainProductId, int $subconId, int $exceptDetailId): void
    {
        $dupes = $this->db->table('main_pricelist_details d')
            ->select('d.id')
            ->join('main_pricelists p', 'p.id = d.main_pricelist_id')
            ->where('d.main_product_id', $mainProductId)
            ->where('p.subcon_id', $subconId)
            ->where('d.id !=', $exceptDetailId)
            ->where('d.status', 1)
            ->get()->getResultArray();

        if (empty($dupes)) {
            return;
        }

        $this->db->table('main_pricelist_details')
            ->whereIn('id', array_column($dupes, 'id'))
            ->update(['status' => 0]);
    }
}
