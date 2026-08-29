<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ImportMode;
use App\Enums\TransactionFlag;
use App\Enums\InventoryMovementType;
use App\Exceptions\NotFoundException;
use App\Support\ServiceFactory;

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

    /**
     * Penerimaan material menambah stok subcon (§37).
     *
     * Dulu saldonya ditimpa langsung lewat `adjustQuantity()`, sehingga yang
     * tersimpan hanya angka akhirnya — tanpa sebab, tanpa dokumen, tanpa kunci
     * baris. Sekarang lewat `InventoryService`, sehingga penambahan ini menjadi
     * satu baris ledger yang dapat ditelusuri balik ke transaksinya (§59, §63).
     *
     * Stok bertambah sebesar QTY DITERIMA, bukan qty dikirim (§37) — nilai itu
     * sudah dikonversi ke satuan stok oleh pemanggil.
     */
    protected function applyReceivedQuantity(
        int $materialId,
        float $quantityReceived,
        float $quantityNeeded,
        int $transactionId,
        ?int $materialOrderDetailId,
    ): void {
        unset($quantityNeeded);

        if ($quantityReceived == 0.0) {
            // Mutasi nol tidak menyatakan apa pun; jangan mengotori ledger.
            return;
        }

        try {
            $this->mainProductDetailRepository->findByIdOrFail($materialId);
        } catch (NotFoundException) {
            return;
        }

        ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $materialId,
            type: InventoryMovementType::MATERIAL_RECEIPT,
            baseQty: $quantityReceived,
            documentType: 'transaction',
            documentId: $transactionId,
            documentItemId: $materialOrderDetailId,
            actorId: (int) (session()->get('user_id') ?? 0) ?: null,
        );
    }
}
