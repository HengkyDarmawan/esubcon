<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ImportMode;
use App\Enums\TransactionFlag;
use App\Exceptions\NotFoundException;

final class TransactionService extends AbstractTransactionService
{
    protected function importMode(): ImportMode
    {
        return ImportMode::MAIN_PRODUCT;
    }

    protected function finishedMaterialTable(): string
    {
        return 'materials';
    }

    /** Transaction (master) controller does not toggle the transaction_material flag. */
    protected function transactionFlagValue(): ?int
    {
        return null;
    }

    protected function resolveSubconForSave(string $vendor): array
    {
        $subcon = $this->subconRepository->findByCode($vendor);
        if ($subcon === null) {
            throw NotFoundException::forEntity('Subcon', $vendor);
        }
        return $subcon;
    }

    /** Master flow records raw available_before as material_transactions.quantity. */
    protected function computeMaterialTransactionQuantity(array $material, array $allocation): float
    {
        return $allocation['available_before'];
    }

    /** Master flow updates the legacy `materials` table on finish. */
    protected function applyReceivedQuantity(int $materialId, float $quantityReceived, float $quantityNeeded): void
    {
        try {
            $material = $this->materialRepository->findByIdOrFail($materialId);
        } catch (NotFoundException) {
            return;
        }

        $this->materialRepository->adjustStock(
            materialId: $materialId,
            quantity: (float) $material['quantity'] + $quantityReceived,
        );
    }
}
