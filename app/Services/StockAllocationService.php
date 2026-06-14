<?php

declare(strict_types=1);

namespace App\Services;

use Psr\Log\LoggerInterface;

final class StockAllocationService extends BaseService
{
    public function __construct(LoggerInterface $logger)
    {
        parent::__construct($logger);
    }

    /**
     * Build a stock map keyed by material identity (NOT by array index).
     * Same material appearing in multiple FG BOMs is counted once, so depletion is shared correctly.
     *
     * @param array<int, array{boms: array}> $details
     * @return array<string, float>
     */
    public function buildGlobalStock(array $details): array
    {
        $globalStock = [];

        foreach ($details as $detail) {
            foreach (($detail['boms'] ?? []) as $material) {
                $key = $this->materialKey($material);
                if ($key === null) {
                    continue;
                }
                $globalStock[$key] ??= (float) ($material['material_quantity_real'] ?? 0);
            }
        }

        return $globalStock;
    }

    /**
     * Compute the shortage / available_after for a single BOM line.
     *
     * @return array{available_before: float, needed: float, shortage: float, available_after: float}
     */
    public function computeShortage(float $availableBefore, float $needed): array
    {
        $shortage       = 0.0;
        $availableAfter = $availableBefore;

        if ($needed > 0) {
            if ($needed <= $availableBefore) {
                $availableAfter = $availableBefore - $needed;
            } else {
                $shortage       = $needed - $availableBefore;
                $availableAfter = 0.0;
            }
        }

        return [
            'available_before' => $availableBefore,
            'needed'           => $needed,
            'shortage'         => $shortage,
            'available_after'  => $availableAfter,
        ];
    }

    /** Canonical identity for a material row — prefers main_product_detail_id, falls back to material_id. */
    public function materialKey(array $material): ?string
    {
        $key = $material['main_product_detail_id']
            ?? $material['material_id']
            ?? null;
        return $key === null ? null : (string) $key;
    }
}
