<?php

namespace App\Models;

use CodeIgniter\Model;

class JurnalPenutupModel extends Model
{
    protected $table            = 'jurnal_penutup';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'no_jurnal',
        'periode',
        'tanggal',
        'keterangan',
        'status',
        'generated_by',
        'confirmed_by',
        'confirmed_at',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function generateNoJurnal(): string
    {
        $yearMonth = date('Ym');
        $last = $this->like('no_jurnal', 'JP-' . $yearMonth, 'after')
            ->orderBy('no_jurnal', 'desc')
            ->first();

        $seq = $last ? ((int) explode('-', $last['no_jurnal'])[2] + 1) : 1;

        return sprintf('JP-%s-%04d', $yearMonth, $seq);
    }
}
