<?php

namespace App\Models;

use CodeIgniter\Model;

class Transactions extends Model
{
    protected $table            = 'transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code',
        'name_sj',
        'status_sj',
        'status_accept_item',
        'status_production',
        'status_fg',
        'status_bill',
        'status_cancel',
        'date',
        'created_by',
        'updated_by',
        'vendor',
        'subcon_id',
        'generate_po_material_subcon_by',
        'confirm_po_material_subcon_by',
        'confirm_po_material_irc_by',
        'finished_irc_by',
        'generate_po_material_subcon_at',
        'confirm_po_material_subcon_at',
        'confirm_po_material_irc_at',
        'finished_irc_at',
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

    public function getWithDetails($id)
    {
        $data = $this->db->table('transactions')->select("
            transactions.*,
            subcons.address as subcons_address,
            subcons.name as subcons_name,
            subcons.phone as subcons_phone,
            subcons.email as subcons_email,
            users1.username as users1_username,
            users2.username as users2_username,
            users3.username as users3_username,
            users4.username as users4_username,
            subcons.phone as subcons_phone
        ")
        ->join('subcons', 'subcons.id = transactions.subcon_id', 'left')
        ->join('users users1', 'users1.id = transactions.generate_po_material_subcon_by', 'left')
        ->join('users users2', 'users2.id = transactions.confirm_po_material_subcon_by', 'left')
        ->join('users users3', 'users3.id = transactions.confirm_po_material_irc_by', 'left')
        ->join('users users4', 'users4.id = transactions.finished_irc_by', 'left')
        ->where('transactions.id', $id)->get()->getFirstRow('array');

        $data['details'] = $this->db->table('transaction_details')->where('transaction_id', $id)->get()->getResultArray();

        foreach ($data['details'] as $no => $value) {
            $today = date("Y-m-d");
            $product = $this->db->table('products')->select("
                products.*, 
                products.quantity as products_quantity,
                units.name as unit_name, 
                COALESCE(product_transactions.price, pricelists.grand_total_price_per_pcs, 0) as grand_total_price_per_pcs,
                COALESCE(product_transactions.quantity, products.quantity, 0) as quantity,
                products.qty_temporary,
                pricelists.code as pricelists_code
            ")
            ->join('units', 'units.id = products.unit_id', 'left')
            ->join('pricelists', "pricelists.product_id = products.id AND '$today' BETWEEN pricelists.start_date AND pricelists.end_date", 'left')
            ->join('product_transactions', 'products.id = product_transactions.product_id AND product_transactions.transaction_id = '.$id, 'left')
            ->where('products.id', $value['product_id'])
            ->get()->getFirstRow('array');

            $boms = [];
            if ($product) {
                $boms = $this->db->table('boms')
                    ->select("
                        boms.*, 
                        materials.id as material_id, 
                        materials.name as material_name, 
                        materials.code as material_code, 
                        units.name as unit_name, 
                        COALESCE(material_transactions.quantity, materials.quantity, 0) as material_quantity_real,
                        COALESCE(material_transactions.price, pricelists.grand_total_price_per_pcs, 0) as grand_total_price_per_pcs,
                        COALESCE(material_transactions.bom_quantity, boms.material_quantity, 0) AS material_quantity,
                        pricelists.code as pricelists_code,
                        materials.qty_temporary,
                        materials.quantity as materials_quantity,
                        material_transactions.price2,
                        products.code as product_code
                    ")
                    ->join('materials', 'materials.id = boms.material_id ')
                    ->join('material_transactions', 'materials.id = material_transactions.material_id AND material_transactions.transaction_id = '.$id,'left')
                    ->join('units', 'units.id = materials.unit_id', 'left')
                    ->join('pricelists', "pricelists.material_id = boms.material_id AND '$today' BETWEEN pricelists.start_date AND pricelists.end_date", 'left')
                    ->join('products', 'products.id = boms.product_id', 'left')
                    ->where('boms.product_id', $product['id'])
                    ->orderBy('boms.id', 'ASC')
                    ->get()
                    ->getResultArray();
            }
            $data['details'][$no]['boms'] = $boms;
            $data['details'][$no]['product'] = $product;
        }

        return $data;
    }

    public function getPOStats()
    {
        $builder = $this->builder();
        
        // if ($startDate && $endDate) {
        //     $builder->where('po_date >=', $startDate)
        //            ->where('po_date <=', $endDate);
        // }
        
        return [
            'total_pos' => $builder->countAllResults(false),
            'status_sj' => $builder->where('status_sj', '1')->countAllResults(false),
            'status_bill' => $builder->where('status_bill', '1')->countAllResults(false),
        ];
    }

    public function updateStatus($id, $status)
    {
        $validStatuses = ['draft', 'pending', 'cancelled', 'check_stock', 'delivery_item_to_subcon', 'item_accepted_subcon', 'process_production', 'delivery', 'accept_delivery', 'completed'];
        
        if (!in_array($status, $validStatuses)) {
            return false;
        }
        
        return $this->update($id, [
            'status' => $status,
            'is_draft' => $status === 'draft'
        ]);
    }
}