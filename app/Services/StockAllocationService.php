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
     * Pakai COALESCE snapshot (material_quantity_real) — cocok untuk display/view.
     * Untuk generate PO Material gunakan buildLiveStock() agar selalu pakai stok terkini.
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
     * Build a stock map menggunakan stok live dari main_product_details.quantity,
     * bukan dari COALESCE snapshot. Dipakai saat generateMaterialOrder() agar
     * re-generate selalu menghitung dari kondisi stok terkini, bukan kondisi saat import.
     *
     * Jika $withLock = true, baca dengan SELECT FOR UPDATE — harus dipanggil
     * di dalam DB transaction untuk mencegah race condition concurrent generate.
     *
     * @param array<int, array{boms: array}> $details
     * @return array<string, float>
     */
    public function buildLiveStock(array $details, bool $withLock = false): array
    {
        $liveStock = [];
        $db        = $withLock ? \Config\Database::connect() : null;

        foreach ($details as $detail) {
            foreach (($detail['boms'] ?? []) as $material) {
                $key = $this->materialKey($material);
                if ($key === null) {
                    continue;
                }
                if (isset($liveStock[$key])) {
                    continue;
                }

                if ($withLock && $db !== null) {
                    // Pessimistic lock — mencegah 2 proses concurrent baca stok yang sama sebelum reserve.
                    $row = $db->query(
                        'SELECT quantity FROM main_product_details WHERE id = ? FOR UPDATE',
                        [(int) $key],
                    )->getRowArray();
                    $liveStock[$key] = (float) ($row['quantity'] ?? 0);
                } else {
                    $liveStock[$key] = (float) ($material['materials_quantity'] ?? $material['material_quantity_real'] ?? 0);
                }
            }
        }

        return $liveStock;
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
