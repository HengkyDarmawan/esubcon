<?php

namespace App\Models;

use CodeIgniter\Model;

class StockReservationModel extends Model
{
    protected $table            = 'stock_reservations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'material_id',
        'transaction_id',
        'material_order_detail_id',
        'qty_reserved',
        'status',
        'released_reason',
        'released_at',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'material_id'    => 'required|integer',
        'transaction_id' => 'required|integer',
        'qty_reserved'   => 'required|decimal|greater_than_equal_to[0]',
        'status'         => 'required|in_list[active,released]',
    ];
}
