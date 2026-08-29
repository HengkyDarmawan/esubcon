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

    /**
     * @deprecated Pakai `InventoryService::post()` / `postForDetail()`.
     *
     * Menimpa saldo stok tanpa mencatat sebabnya — persis pola yang temuan
     * C-08 larang (§59). Sudah tidak ada pemanggilnya; dibiarkan sebentar
     * sebagai penanda selama masa transisi (§146), dan `spark
     * inventory:reconcile` yang akan menangkapnya bila terpakai lagi.
     */
    public function adjustQuantity(int $mainProductDetailId, float $newQuantity): void
    {
        log_message(
            'warning',
            '[Inventory] adjustQuantity() dipanggil — stok berubah di luar ledger (§59, C-08).',
            ['main_product_detail_id' => $mainProductDetailId],
        );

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
