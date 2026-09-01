<?php

namespace App\Models;

use CodeIgniter\Model;

class JurnalUmumDetailModel extends Model
{
    protected $table            = 'jurnal_umum_detail';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'jurnal_umum_id',
        'no_akun',
        'nama_akun',
        'keterangan',
        'debet',
        'kredit',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getByJurnalId(int $jurnalId): array
    {
        return $this->where('jurnal_umum_id', $jurnalId)->findAll();
    }

    /** Hitung saldo per akun dari semua jurnal umum yang belum dihapus */
    public function getSaldoPerAkun(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $db = \Config\Database::connect();

        $builder = $db->table('jurnal_umum_detail jud')
            ->select('jud.no_akun, jud.nama_akun, SUM(jud.debet) as total_debet, SUM(jud.kredit) as total_kredit')
            ->join('jurnal_umum ju', 'ju.id = jud.jurnal_umum_id')
            ->where('ju.deleted_at IS NULL')
            ->groupBy('jud.no_akun, jud.nama_akun')
            ->orderBy('jud.no_akun', 'asc');

        if ($dateFrom) {
            $builder->where('ju.tanggal >=', $dateFrom);
        }
        if ($dateTo) {
            $builder->where('ju.tanggal <=', $dateTo);
        }

        return $builder->get()->getResultArray();
    }
}
