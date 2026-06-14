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
}
