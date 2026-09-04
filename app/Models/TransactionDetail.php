<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionDetail extends Model
{
    protected $table            = 'transaction_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'transaction_id',
        'code',
        'qty',
        'description',
        'total',
        'balance',
        'created_by',
        'updated_by',
        'product_id',
        'product_code',
        'product_name',
        'detail',
        'qty_available',
        'straight_cut',
        'fix_main_bom_id',
        'fix_main_pricelist_detail_id',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules = [];
    protected $validationMessages = [];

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

    /*
     * `getDetailsWithProducts()` DIHAPUS.
     *
     * Ia menghitung `(pod.quantity * prd.total_price) as line_total` — perkalian
     * mentah tanpa konversi satuan (§12) — dan tidak dipanggil satu tempat pun.
     * Namanya sama persis dengan method hidup di `PurchaseOrderDetail`, sehingga
     * mudah dikira jalur yang dipakai; justru itu yang membuatnya perlu dibuang,
     * bukan dibiarkan. Subtotal yang benar dihitung `PricingService`.
     */
}