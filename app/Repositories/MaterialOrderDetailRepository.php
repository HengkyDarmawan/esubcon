<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\MaterialOrderStatus;
use App\Models\MaterialOrderDetailModel;
use Psr\Log\LoggerInterface;

final class MaterialOrderDetailRepository extends BaseRepository
{
    public function __construct(MaterialOrderDetailModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MaterialOrderDetail';
    }

    /** Persist one material-order line with quantity needs and pricing. */
    public function recordLine(
        int $materialOrderId,
        int $productId,
        int $materialId,
        float $quantityNeeded,
        float $quantityOrdered,
        float $totalPrice,
        string $unit,
    ): int {
        return $this->create([
            'material_order_id' => $materialOrderId,
            'product_id'        => $productId,
            'material_id'       => $materialId,
            'quantity_needed'   => $quantityNeeded,
            'quantity_ordered'  => $quantityOrdered,
            'quantity_received' => 0,
            'total_price'       => $totalPrice,
            'status'            => MaterialOrderStatus::PENDING->value,
            'unit1'             => $unit,
        ]);
    }
}
