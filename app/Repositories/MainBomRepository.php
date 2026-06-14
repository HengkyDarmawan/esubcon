<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\RecordStatus;
use App\Models\MainBomModel;
use Psr\Log\LoggerInterface;

final class MainBomRepository extends BaseRepository
{
    public function __construct(MainBomModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MainBom';
    }

    /** Find the active BOM for a main product. */
    public function findActiveByMainProduct(int $mainProductId): ?array
    {
        return $this->safeCall(
            operation: 'findActiveByMainProduct',
            callback: fn () => $this->model
                ->where('main_boms.main_product_id', $mainProductId)
                ->where('main_boms.status', RecordStatus::ACTIVE->dbValue())
                ->first(),
            context: ['main_product_id' => $mainProductId],
        );
    }
}
