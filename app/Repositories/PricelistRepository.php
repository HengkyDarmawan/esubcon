<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PricelistModel;
use Psr\Log\LoggerInterface;

final class PricelistRepository extends BaseRepository
{
    public function __construct(PricelistModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'Pricelist';
    }

    /** Find an active pricelist for a material on a given date. */
    /**
     * Harga material yang berlaku pada satu tanggal.
     *
     * ---------------------------------------------------------------------
     * `end_date` KOSONG BERARTI MASIH BERLAKU
     *
     * Sebelumnya syaratnya `end_date >= $referenceDate` saja. Dalam SQL,
     * perbandingan dengan NULL menghasilkan NULL — bukan true — sehingga
     * setiap pricelist tanpa tanggal akhir TIDAK PERNAH ditemukan.
     *
     * Itu bukan kasus pinggiran: "berlaku sampai dibatalkan" adalah bentuk
     * kesepakatan harga yang paling biasa, dan `pricelists.end_date` memang
     * nullable. Pada database ini, 18 dari 18 pricelist material berakhir
     * kosong — artinya lookup ini selalu mengembalikan null, `unit_price`
     * selalu 0, dan seluruh baris PO material terbit tanpa harga.
     *
     * Yang membuatnya bertahan lama justru diamnya: tidak ada galat, tidak ada
     * baris yang hilang, hanya angka nol yang terlihat seperti "harganya
     * memang belum diisi".
     * ---------------------------------------------------------------------
     */
    public function findActiveForMaterial(int $materialId, string $referenceDate): ?array
    {
        return $this->safeCall(
            operation: 'findActiveForMaterial',
            callback: fn () => $this->model
                ->where('material_id', $materialId)
                ->where('start_date <=', $referenceDate)
                ->groupStart()
                    ->where('end_date >=', $referenceDate)
                    ->orWhere('end_date', null)
                ->groupEnd()
                // Bila ada lebih dari satu yang berlaku, yang TERBARU menang —
                // kesepakatan yang lebih baru menggantikan yang lama, dan
                // memilih sembarang di antaranya membuat harga berubah-ubah
                // tanpa sebab yang dapat dijelaskan.
                ->orderBy('start_date', 'DESC')
                ->orderBy('id', 'DESC')
                ->first(),
            context: ['material_id' => $materialId, 'reference_date' => $referenceDate],
        );
    }
}
