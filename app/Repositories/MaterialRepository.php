<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MaterialModel;
use Psr\Log\LoggerInterface;

final class MaterialRepository extends BaseRepository
{
    public function __construct(MaterialModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'Material';
    }

    /** Apply received-quantity adjustments to a material's stock. */
    public function adjustStock(int $materialId, float $quantity): void
    {
        $this->updateById($materialId, ['quantity' => $quantity]);
    }
}
