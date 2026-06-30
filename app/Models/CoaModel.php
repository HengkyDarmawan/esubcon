<?php

namespace App\Models;

use CodeIgniter\Model;

class CoaModel extends Model
{
    protected $table            = 'coa';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'kode_akun',
        'nama_akun',
        'tipe_akun',
        'saldo_normal',
        'is_active',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules    = [];
    protected $validationMessages = [];
    protected $skipValidation     = false;

    public function getActive(): array
    {
        return $this->where('is_active', true)->orderBy('kode_akun', 'asc')->findAll();
    }

    public function getNominalAccounts(): array
    {
        return $this->whereIn('tipe_akun', ['pendapatan', 'beban', 'ikhtisar_lr'])
            ->where('is_active', true)
            ->orderBy('kode_akun', 'asc')
            ->findAll();
    }
}
