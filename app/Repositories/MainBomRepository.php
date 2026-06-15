<?php

declare(strict_types=1);

namespace App\Repositories;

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

    /** Return all BOM rows for the FG+subcon pair, ordered by expiry ASC (soonest first, NULLs last). */
    public function listByMainProductAndSubcon(int $mainProductId, int $subconId): array
    {
        return (array) $this->safeCall(
            operation: 'listByMainProductAndSubcon',
            callback: fn () => $this->model
                ->where('main_boms.main_product_id', $mainProductId)
                ->where('main_boms.subcon_id', $subconId)
                ->orderBy('main_boms.expired_date', 'ASC')
                ->findAll(),
            context: ['main_product_id' => $mainProductId, 'subcon_id' => $subconId],
        );
    }
}
