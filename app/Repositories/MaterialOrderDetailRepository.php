<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\MaterialOrderStatus;
use App\Models\MaterialOrderDetailModel;
use Psr\Log\LoggerInterface;

final class MaterialOrderDetailRepository extends BaseRepository
{
    public function __construct(MaterialOrderDetailModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MaterialOrderDetail';
    }

    /**
     * Hapus baris detail hasil generate otomatis untuk sebuah transaksi.
     * Baris manual (Others Material) dipertahankan agar tidak hilang saat re-generate.
     */
    public function deleteAutoByTransaction(int $transactionId): void
    {
        $this->safeCall(
            operation: 'deleteAutoByTransaction',
            callback: function () use ($transactionId): bool {
                $headerRows = $this->db()->table('material_orders')
                    ->select('id')
                    ->where('purchase_order_id', $transactionId)
                    ->get()->getResultArray();

                $headerIds = array_map(static fn ($r): int => (int) $r['id'], $headerRows);
                if ($headerIds === []) {
                    return true;
                }

                return $this->db()->table('material_order_details')
                    ->whereIn('material_order_id', $headerIds)
                    ->where('(material_order_details.is_manual IS NULL OR material_order_details.is_manual = false)')
                    ->delete();
            },
            context: ['transaction_id' => $transactionId],
        );
    }

    /** Persist one material-order line with quantity needs and pricing. */
    public function recordLine(
        int $materialOrderId,
        int $productId,
        int $materialId,
        float $quantityNeeded,
        float $quantityOrdered,
        string $unit,
        float $unitPrice = 0.0,
        ?string $unitStock = null,
        string $unit2 = '',
        float $fgOrderedQty = 0.0,
        float $bomPerFg = 0.0,
    ): int {
        return $this->create([
            'material_order_id' => $materialOrderId,
            'product_id'        => $productId,
            'material_id'       => $materialId,
            'quantity_needed'   => $quantityNeeded,
            'quantity_ordered'  => $quantityOrdered,
            'quantity_received' => 0,
            'unit_price'        => $unitPrice,
            'total_price'       => $quantityOrdered * $unitPrice,
            'status'            => MaterialOrderStatus::PENDING->value,
            'unit1'             => $unit,
            'unit_stock'        => $unitStock,
            'unit2'             => $unit2 !== '' ? $unit2 : null,
            'fg_ordered_qty'    => $fgOrderedQty > 0 ? $fgOrderedQty : null,
            'bom_per_fg'        => $bomPerFg > 0 ? $bomPerFg : null,
        ]);
    }
}
