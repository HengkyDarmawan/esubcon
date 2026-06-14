<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ImportMode;
use App\Enums\TransactionFlag;
use App\Exceptions\NotFoundException;

final class TransactionMaterialService extends AbstractTransactionService
{
    protected function importMode(): ImportMode
    {
        return ImportMode::SUBCON_PRODUCT;
    }

    protected function finishedMaterialTable(): string
    {
        return 'main_product_details';
    }

    /** Material flow flips `transaction_material` to MATERIAL during material order generation. */
    protected function transactionFlagValue(): ?int
    {
        return TransactionFlag::MATERIAL->value;
    }

    protected function resolveSubconForSave(string $vendor): array
    {
        $subcon = $this->subconRepository->findByName($vendor);
        if ($subcon === null) {
            throw NotFoundException::forEntity('Subcon', $vendor);
        }
        return $subcon;
    }

    /** Material flow divides material_transactions.quantity by the BOM ratio. */
    protected function computeMaterialTransactionQuantity(array $material, array $allocation): float
    {
        $ratio = $this->unitConverter->pickBomRatio($material, default: 1.0);
        return $allocation['available_before'] / $ratio;
    }

    /** Material flow updates main_product_details quantity on finish. */
    protected function applyReceivedQuantity(int $materialId, float $quantityReceived, float $quantityNeeded): void
    {
        unset($quantityNeeded);
        try {
            $detail = $this->mainProductDetailRepository->findByIdOrFail($materialId);
        } catch (NotFoundException) {
            return;
        }

        $this->mainProductDetailRepository->adjustQuantity(
            mainProductDetailId: $materialId,
            newQuantity: (float) $detail['quantity'] + $quantityReceived,
        );
    }
}
