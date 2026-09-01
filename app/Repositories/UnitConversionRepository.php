<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\UnitConversionModel;
use Psr\Log\LoggerInterface;

final class UnitConversionRepository extends BaseRepository
{
    public function __construct(UnitConversionModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'UnitConversion';
    }

    /** Find conversion in direction unit_id → unit_id2 (forward). */
    public function findForward(int $fromUnitId, int $toUnitId): ?array
    {
        return $this->safeCall(
            operation: 'findForward',
            callback: fn () => $this->model
                ->where('unit_id', $fromUnitId)
                ->where('unit_id2', $toUnitId)
                ->first(),
            context: ['from' => $fromUnitId, 'to' => $toUnitId],
        );
    }

    /** Find conversion in direction unit_id2 → unit_id (reverse). */
    public function findReverse(int $fromUnitId, int $toUnitId): ?array
    {
        return $this->safeCall(
            operation: 'findReverse',
            callback: fn () => $this->model
                ->where('unit_id2', $fromUnitId)
                ->where('unit_id', $toUnitId)
                ->first(),
            context: ['from' => $fromUnitId, 'to' => $toUnitId],
        );
    }

    /** Fetch all conversions newest first (used in dropdowns). */
    public function allNewestFirst(): array
    {
        return $this->safeCall(
            operation: 'allNewestFirst',
            callback: fn (): array => $this->model
                ->select('unit_conversions.*')
                ->orderBy('id', 'DESC')
                ->findAll(),
        );
    }
}
