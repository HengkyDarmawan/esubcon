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

    /**
     * Alur master memperbarui tabel `materials` yang lama.
     *
     * BELUM masuk `inventory_movements`. Ledger (§59) menghitung stok per
     * subcon lewat `main_product_details`, sedangkan `materials.quantity`
     * adalah stok global tanpa pemilik — dua konsep yang berbeda, dan
     * menggabungkannya tanpa memutuskan mana yang benar berarti mengarang
     * aturan bisnis ketiga (§149).
     *
     * Dicatat di docs/audit/BRANCH_COMPARISON.md sebagai sisa port 6.
     */
    protected function applyReceivedQuantity(
        int $materialId,
        float $quantityReceived,
        float $quantityNeeded,
        int $transactionId,
        ?int $materialOrderDetailId,
    ): void {
        unset($transactionId, $materialOrderDetailId);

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
