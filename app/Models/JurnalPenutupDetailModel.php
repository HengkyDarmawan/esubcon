<?php

namespace App\Models;

use CodeIgniter\Model;

class JurnalPenutupDetailModel extends Model
{
    protected $table            = 'jurnal_penutup_detail';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'jurnal_penutup_id',
        'no_akun',
        'nama_akun',
        'keterangan',
        'debet',
        'kredit',
    ];

    protected $useTimestamps = false;

    public function getByJurnalId(int $jurnalId): array
    {
        return $this->where('jurnal_penutup_id', $jurnalId)->findAll();
    }
}
