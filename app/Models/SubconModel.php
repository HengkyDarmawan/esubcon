<?php

namespace App\Models;

use CodeIgniter\Model;

class SubconModel extends Model
{
    protected $table            = 'subcons';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = ['code', 'name', 'email', 'phone', 'address', 'main', 'npwp', 'fax', 'sk_pengukuhan'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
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

    /**
     * Subcon utama (admin/principal, mis. PT IRC) — sumber kebenaran tunggal.
     * Menghormati soft delete (hanya yang aktif). Dipakai di PDF, transaksi,
     * delivery, dan retur agar definisi "subcon utama" konsisten di seluruh sistem.
     *
     * @return array|null
     */
    public function getMain()
    {
        return $this->where('main', 1)->first();
    }

    /**
     * Subcon utama untuk dokumen sebuah transaksi.
     * Jika transaksi punya snapshot (main_subcon_id), pakai itu — TERKUNCI,
     * tetap tampil walau subcon kemudian dinonaktifkan (withDeleted).
     * Bila tidak ada snapshot (data sangat lama), fallback ke main aktif sekarang.
     *
     * @return array|null
     */
    public function getMainForTransaction(int|string|null $snapshotId)
    {
        if (!empty($snapshotId)) {
            return $this->withDeleted()->find($snapshotId);
        }
        return $this->getMain();
    }

    protected function generateCode(array $data)
    {
        if (! isset($data['data']['code']) || empty($data['data']['code'])) {
            $last = $this->orderBy('id', 'DESC')->first();

            if ($last) {
                $lastCode = $last['code'];
                $number = (int) substr($lastCode, 2);
                $newCode = 'SC' . str_pad($number + 1, 6, '0', STR_PAD_LEFT);
            } else {
                $newCode = 'SC000001';
            }

            $data['data']['code'] = $newCode;
        }

        return $data;
    }
}
