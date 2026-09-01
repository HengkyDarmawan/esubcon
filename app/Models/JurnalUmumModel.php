<?php

namespace App\Models;

use CodeIgniter\Model;

class JurnalUmumModel extends Model
{
    protected $table            = 'jurnal_umum';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'no_jurnal',
        'tanggal',
        'keterangan',
        'tipe',
        'created_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules    = [];
    protected $validationMessages = [];
    protected $skipValidation     = false;

    /** Generate nomor jurnal berikutnya berdasarkan prefix tipe */
    public function generateNoJurnal(string $tipe): string
    {
        $prefix = match ($tipe) {
            'AJP'         => 'AJP',
            'penutup_bb'  => 'BB',
            'penutup_jp'  => 'JP',
            default       => 'JU',
        };

        $yearMonth = date('Ym');
        $last = $this->like('no_jurnal', $prefix . '-' . $yearMonth, 'after')
            ->orderBy('no_jurnal', 'desc')
            ->withDeleted()
            ->first();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last['no_jurnal']);
            $seq   = (int) end($parts) + 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $yearMonth, $seq);
    }

    /** Cek apakah Buku Besar sudah ditutup */
    public function isBukuBesarClosed(): bool
    {
        return $this->where('tipe', 'penutup_bb')->countAllResults() > 0;
    }

    /** Cek apakah Jurnal Penutup sudah ditutup */
    public function isJurnalPenutupClosed(): bool
    {
        return $this->where('tipe', 'penutup_jp')->countAllResults() > 0;
    }
}
