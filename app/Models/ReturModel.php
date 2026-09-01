<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Enums\ReturDirection;
use App\Support\ServiceFactory;

/**
 * Retur dua arah, lintas transaksi (AUDIT_AND_REFACTOR.md §34, §35, §37, §64).
 *
 * Model ini sekarang HANYA membaca dan menulis barisnya. Seluruh akibat pada
 * stok ada di `ReturService`, karena dua kekeliruan lama lahir justru dari
 * mencampurkan keduanya di sini:
 *
 *   - `confirmRetur()` mencari barisnya lewat `main_product_details.id`, lalu
 *     menulis hasilnya dengan `$mainProductModel->update($detail['product_id'])`
 *     — id baris STOK dipakai untuk memperbarui tabel PRODUK. Yang berubah
 *     adalah produk lain yang kebetulan ber-id sama.
 *   - Cabang `else`-nya menyisipkan `subcon_id` dan `is_active` ke
 *     `main_products`, yang tidak punya kedua kolom itu — sehingga jalur itu
 *     tidak pernah dapat berhasil.
 *
 * Keduanya hilang bersama method itu. Stok kini hanya berubah lewat
 * `InventoryService`, yang mencatat setiap perubahan beserta sebabnya (§59).
 *
 * @see \App\Services\ReturService
 */
class ReturModel extends Model
{
    protected $table            = 'returs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code',
        'date',
        'direction',
        'from_subcon_id',
        'to_subcon_id',
        'status',
        'notes',
        'created_by',
        'approved_by',
        'confirmed_by',
        'confirmed_at',
    ];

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
    protected $validationRules = [
        'date'      => 'required|valid_date',
        'direction' => 'required|in_list[MATERIAL_TO_IRC,FG_TO_SUBCON]',
        'status'    => 'permit_empty|in_list[draft,confirm]',
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['generateCode'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    /**
     * Nomor dokumen diserahkan ke DocumentCodeService (§62, §72).
     *
     * Isi lama method ini menghasilkan nomor dengan membaca baris terakhir
     * (atau menghitung baris hari ini) lalu menambah satu — dua request
     * bersamaan menerima nomor yang sama. Lihat temuan audit H-01.
     *
     * Kedua arah bernomor terpisah: `RTR` untuk retur material, `RTRFG` untuk
     * retur barang jadi.
     *
     * @see \App\Services\DocumentCodeService::next()
     */
    protected function generateCode(array $data)
    {
        if (empty($data['data']['code'])) {
            $direction = ReturDirection::tryFrom((string) ($data['data']['direction'] ?? ''))
                ?? ReturDirection::MATERIAL_TO_IRC;

            $data['data']['code'] = ServiceFactory::documentCodeService()->next($direction->documentCodeKey());
        }

        return $data;
    }

    /**
     * Satu retur beserta barisnya.
     *
     * Transaksi asal diambil dari BARIS, bukan dari header: satu retur dapat
     * memuat barang dari beberapa transaksi sekaligus (§64).
     */
    public function getWithDetails($id)
    {
        return ServiceFactory::returService()->find((int) $id);
    }

    /**
     * Daftar retur untuk layar, dengan penyaringan.
     *
     * @param array<string, mixed> $filters
     */
    public function getList($filters = [])
    {
        $builder = $this->select('returs.*,
                sf.name AS from_subcon_name,
                st.name AS to_subcon_name,
                users.username AS created_by_name')
            ->join('subcons sf', 'sf.id = returs.from_subcon_id', 'left')
            ->join('subcons st', 'st.id = returs.to_subcon_id', 'left')
            ->join('users', 'users.id = returs.created_by', 'left');

        if (! empty($filters['direction'])) {
            $builder->where('returs.direction', $filters['direction']);
        }

        if (! empty($filters['status'])) {
            $builder->where('returs.status', $filters['status']);
        }

        // Lintas transaksi: satu retur cocok bila SALAH SATU barisnya berasal
        // dari transaksi yang dicari.
        if (! empty($filters['transaction_id'])) {
            $builder->whereIn(
                'returs.id',
                static function ($sub) use ($filters) {
                    return $sub->select('retur_id')
                        ->from('retur_details')
                        ->where('transaction_id', $filters['transaction_id']);
                },
            );
        }

        if (! empty($filters['date_from'])) {
            $builder->where('returs.date >=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $builder->where('returs.date <=', $filters['date_to']);
        }

        if (! empty($filters['search'])) {
            $builder->groupStart()
                ->like('returs.code', $filters['search'])
                ->orLike('sf.name', $filters['search'])
                ->orLike('st.name', $filters['search'])
                ->groupEnd();
        }

        return $builder->orderBy('returs.id', 'DESC');
    }
}
