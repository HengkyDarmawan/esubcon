<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use Psr\Log\LoggerInterface;

final class PurchaseOrderRepository extends BaseRepository
{
    public function __construct(
        PurchaseOrder $model,
        private readonly PurchaseOrderDetail $detailModel,
        LoggerInterface $logger,
    ) {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'PurchaseOrder';
    }

    /** Fetch a PO detail rows joined with their products via the model's custom method. */
    public function findDetailsWithProducts(int $purchaseOrderId): array
    {
        return $this->safeCall(
            operation: 'findDetailsWithProducts',
            callback: fn (): array => $this->detailModel->getDetailsWithProducts($purchaseOrderId),
            context: ['purchase_order_id' => $purchaseOrderId],
        );
    }
}
