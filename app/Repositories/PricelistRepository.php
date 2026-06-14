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
    public function findActiveForMaterial(int $materialId, string $referenceDate): ?array
    {
        return $this->safeCall(
            operation: 'findActiveForMaterial',
            callback: fn () => $this->model
                ->where('material_id', $materialId)
                ->where('start_date <=', $referenceDate)
                ->where('end_date >=', $referenceDate)
                ->first(),
            context: ['material_id' => $materialId, 'reference_date' => $referenceDate],
        );
    }
}
