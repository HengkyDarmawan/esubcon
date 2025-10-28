<?php

namespace App\Models;

use CodeIgniter\Model;

class SecondProductModel extends Model
{
    protected $table            = 'second_products';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['code', 'name', 'unit_id', 'subcon_id', 'quantity', 'main'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = null;

    // Validation
    protected $validationRules = [
        'code'      => 'required|max_length[100]',
        'name'      => 'required|max_length[255]',
        'unit_id'   => 'required|integer',
        'subcon_id' => 'required|integer',
        'quantity'  => 'permit_empty|decimal'
    ];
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

    public function findOrCreate($code, $name, $unitId, $subconId, $quantity = 0, $main = 0) // Mending hanya create, test ae
    {
        $existing = $this->where('code', $code)
            ->where('unit_id', $unitId)
            ->where('subcon_id', $subconId)
            ->first();

        // if ($existing) {
        //     $newQty = $existing['quantity'] + $quantity;
        //     $this->update($existing['id'], ['quantity' => $newQty]);
        //     return $existing['id'];
        // } else {
            $data = [
                'code'      => $code,
                'name'      => $name,
                'unit_id'   => $unitId,
                'subcon_id' => $subconId,
                'quantity'  => $quantity,
                'main'      => $main
            ];
            return $this->insert($data);
        // }
    }

    public function updateQuantity($id, $quantity, $operation = 'add')
    {
        $product = $this->find($id);
        if (!$product) {
            return false;
        }

        $newQty = $operation === 'add' 
            ? $product['quantity'] + $quantity 
            : $product['quantity'] - $quantity;

        return $this->update($id, ['quantity' => max(0, $newQty)]);
    }
}