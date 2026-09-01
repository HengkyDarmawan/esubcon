<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\UnitModel;
use Psr\Log\LoggerInterface;

final class UnitRepository extends BaseRepository
{
    public function __construct(UnitModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'Unit';
    }

    /** Fetch all units sorted by newest first (used in dropdowns). */
    public function allNewestFirst(): array
    {
        return $this->safeCall(
            operation: 'allNewestFirst',
            callback: fn (): array => $this->model->orderBy('id', 'DESC')->findAll(),
        );
    }

    /** Look up a unit by its display name. */
    public function findByName(string $name): ?array
    {
        return $this->safeCall(
            operation: 'findByName',
            callback: fn () => $this->model->where('name', $name)->first(),
            context: ['name' => $name],
        );
    }
}
