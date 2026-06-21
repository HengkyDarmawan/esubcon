<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MainProductDetailModel;
use Psr\Log\LoggerInterface;

final class MainProductDetailRepository extends BaseRepository
{
    public function __construct(MainProductDetailModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MainProductDetail';
    }

    /** Add the received quantity to the running quantity counter. */
    public function adjustQuantity(int $mainProductDetailId, float $newQuantity): void
    {
        $this->updateById($mainProductDetailId, ['quantity' => $newQuantity]);
    }

    /**
     * Baca quantity stok live dengan pessimistic lock (SELECT FOR UPDATE).
     * Harus dipanggil di dalam DB transaction untuk mencegah race condition
     * saat dua user generate PO Material bersamaan menggunakan material yang sama.
     * Return null jika record tidak ditemukan.
     */
    public function findQuantityForUpdate(int $mainProductDetailId): ?float
    {
        $db  = \Config\Database::connect();
        $row = $db->query(
            'SELECT quantity FROM main_product_details WHERE id = ? FOR UPDATE',
            [$mainProductDetailId],
        )->getRowArray();

        return $row !== null ? (float) $row['quantity'] : null;
    }
}
