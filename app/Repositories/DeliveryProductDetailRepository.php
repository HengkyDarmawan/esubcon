<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\DeliveryProductDetailModel;
use Psr\Log\LoggerInterface;

final class DeliveryProductDetailRepository extends BaseRepository
{
    public function __construct(DeliveryProductDetailModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'DeliveryProductDetail';
    }

    /** Fetch every detail row tied to a delivery. */
    public function findByDeliveryId(int $deliveryId): array
    {
        return $this->safeCall(
            operation: 'findByDeliveryId',
            callback: fn (): array => $this->model
                ->where('delivery_product_id', $deliveryId)
                ->findAll(),
            context: ['delivery_id' => $deliveryId],
        );
    }

    /**
     * Jumlahkan qty_received FG yang sudah confirmed (status delivery = 'confirm')
     * untuk kombinasi transaction + product tertentu.
     * Dipakai saat generate PO Material untuk mengurangi kebutuhan FG yang sudah dikirim.
     */
    public function sumConfirmedByTransactionAndProduct(int $transactionId, int $productId): float
    {
        return $this->safeCall(
            operation: 'sumConfirmedByTransactionAndProduct',
            callback: function () use ($transactionId, $productId): float {
                $row = $this->model
                    ->select('COALESCE(SUM(delivery_product_details.qty_received), 0) AS total_received')
                    ->join('delivery_products', 'delivery_products.id = delivery_product_details.delivery_product_id', 'inner')
                    ->where('delivery_product_details.transaction_id', $transactionId)
                    ->where('delivery_product_details.product_id', $productId)
                    ->where('delivery_products.status', 'confirm')
                    ->get()
                    ->getRowArray();

                return (float) ($row['total_received'] ?? 0);
            },
            context: ['transaction_id' => $transactionId, 'product_id' => $productId],
        );
    }
}
