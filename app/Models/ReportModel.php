<?php

namespace App\Models;

use CodeIgniter\Model;

class ReportModel extends Model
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
        'confirm1_by',
        'confirm2_by',
        'confirm3_by',
        'confirm1_at',
        'confirm2_at',
        'confirm3_at',
        'created_at',
        'updated_at',
        'status',
    ];

    public function getNG3Reports($filters = [])
    {
        $builder = $this->db->table('checkups c')
            ->select('
                c.*,
                e.code as employee_code,
                e.name as employee_name,
                e.position as employee_position,
                m.code as machine_code,
                m.name as machine_name,
                p.code as product_code,
                p.name as product_name,
                u.name as unit_name,
                t.code as transaction_code,
                t.name_sj as transaction_name,
                u1.username as confirm1_username,
                u2.username as confirm2_username,
                u3.username as confirm3_username
            ')
            ->join('employees e', 'e.id = c.employee_id', 'left')
            ->join('machines m', 'm.id = c.machine_id', 'left')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->join('transactions t', 't.id = c.transaction_id', 'left')
            ->join('users u1', 'u1.id = c.confirm1_by', 'left')
            ->join('users u2', 'u2.id = c.confirm2_by', 'left')
            ->join('users u3', 'u3.id = c.confirm3_by', 'left')
            ->where('c.total_ng3 >', 0);

        if (!empty($filters['date_from'])) {
            $builder->where('c.date_fix >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('c.date_fix <=', $filters['date_to']);
        }

        if (!empty($filters['employee_id'])) {
            $builder->where('c.employee_id', $filters['employee_id']);
        }

        if (!empty($filters['machine_id'])) {
            $builder->where('c.machine_id', $filters['machine_id']);
        }

        if (!empty($filters['product_id'])) {
            $builder->where('c.product_id', $filters['product_id']);
        }

        if (!empty($filters['transaction_id'])) {
            $builder->where('c.transaction_id', $filters['transaction_id']);
        }

        if (!empty($filters['status'])) {
            $builder->where('c.status', $filters['status']);
        }

        $builder->orderBy('c.date_fix', 'DESC')
                ->orderBy('c.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }

    public function getReportDetail($id)
    {
        $data = $this->db->table('checkups c')
            ->select('
                c.*,
                e.code as employee_code,
                e.name as employee_name,
                e.position as employee_position,
                e.notes as employee_notes,
                m.code as machine_code,
                m.name as machine_name,
                m.type as machine_type,
                m.brand as machine_brand,
                p.code as product_code,
                p.name as product_name,
                p.quantity as product_quantity,
                u.name as unit_name,
                t.code as transaction_code,
                t.name_sj as transaction_name,
                t.status_sj as transaction_status_sj,
                t.vendor as transaction_vendor,
                s.name as subcon_name,
                s.address as subcon_address,
                s.phone as subcon_phone,
                u1.username as confirm1_username,
                u1.email as confirm1_email,
                u2.username as confirm2_username,
                u2.email as confirm2_email,
                u3.username as confirm3_username,
                u3.email as confirm3_email
            ')
            ->join('employees e', 'e.id = c.employee_id', 'left')
            ->join('machines m', 'm.id = c.machine_id', 'left')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->join('transactions t', 't.id = c.transaction_id', 'left')
            ->join('subcons s', 's.id = t.subcon_id', 'left')
            ->join('users u1', 'u1.id = c.confirm1_by', 'left')
            ->join('users u2', 'u2.id = c.confirm2_by', 'left')
            ->join('users u3', 'u3.id = c.confirm3_by', 'left')
            ->where('c.id', $id)
            ->get()
            ->getFirstRow('array');

        return $data;
    }

    public function getNG3Stats($filters = [])
    {
        $builder = $this->db->table('checkups')
            ->selectSum('total_ng3', 'total_ng3')
            ->selectSum('total_production', 'total_production')
            ->where('total_ng3 >', 0);

        if (!empty($filters['date_from'])) {
            $builder->where('date_fix >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('date_fix <=', $filters['date_to']);
        }

        $result = $builder->get()->getFirstRow('array');

        $totalRecords = $this->db->table('checkups')
            ->where('total_ng3 >', 0);

        if (!empty($filters['date_from'])) {
            $totalRecords->where('date_fix >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $totalRecords->where('date_fix <=', $filters['date_to']);
        }

        $result['total_records'] = $totalRecords->countAllResults();
        $result['ng3_percentage'] = $result['total_production'] > 0 
            ? round(($result['total_ng3'] / $result['total_production']) * 100, 2) 
            : 0;

        return $result;
    }

    public function getNG3ByEmployee($filters = [])
    {
        $builder = $this->db->table('checkups c')
            ->select('
                e.id as employee_id,
                e.code as employee_code,
                e.name as employee_name,
                e.position as employee_position,
                COUNT(c.id) as total_checkups,
                SUM(c.total_ng3) as total_ng3,
                SUM(c.total_production) as total_production
            ')
            ->join('employees e', 'e.id = c.employee_id', 'left')
            ->where('c.total_ng3 >', 0)
            ->groupBy('e.id, e.code, e.name, e.position')
            ->orderBy('total_ng3', 'DESC');

        if (!empty($filters['date_from'])) {
            $builder->where('c.date_fix >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('c.date_fix <=', $filters['date_to']);
        }

        return $builder->get()->getResultArray();
    }

    public function getNG3ByProduct($filters = [])
    {
        $builder = $this->db->table('checkups c')
            ->select('
                p.id as product_id,
                p.code as product_code,
                p.name as product_name,
                u.name as unit_name,
                COUNT(c.id) as total_checkups,
                SUM(c.total_ng3) as total_ng3,
                SUM(c.total_production) as total_production
            ')
            ->join('products p', 'p.id = c.product_id', 'left')
            ->join('units u', 'u.id = p.unit_id', 'left')
            ->where('c.total_ng3 >', 0)
            ->groupBy('p.id, p.code, p.name, u.name')
            ->orderBy('total_ng3', 'DESC');

        if (!empty($filters['date_from'])) {
            $builder->where('c.date_fix >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('c.date_fix <=', $filters['date_to']);
        }

        return $builder->get()->getResultArray();
    }

    public function getNG3ByMachine($filters = [])
    {
        $builder = $this->db->table('checkups c')
            ->select('
                m.id as machine_id,
                m.code as machine_code,
                m.name as machine_name,
                COUNT(c.id) as total_checkups,
                SUM(c.total_ng3) as total_ng3,
                SUM(c.total_production) as total_production
            ')
            ->join('machines m', 'm.id = c.machine_id', 'left')
            ->where('c.total_ng3 >', 0)
            ->groupBy('m.id, m.code, m.name')
            ->orderBy('total_ng3', 'DESC');

        if (!empty($filters['date_from'])) {
            $builder->where('c.date_fix >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('c.date_fix <=', $filters['date_to']);
        }

        return $builder->get()->getResultArray();
    }
}