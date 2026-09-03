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
        ?int $pricingUnitId = null,
    ): int {
        $row = [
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
        ];

        // §12 (temuan audit C-01): begitu satuan harga diketahui, subtotal
        // dihitung PricingService dengan mengkonversi kuantitas ke satuan harga
        // lebih dulu — dan snapshot komersialnya ikut disimpan (§14, §82).
        //
        // Selama `pricelists.pricing_unit_id` belum diisi, `$pricingUnitId`
        // bernilai null dan baris di atas dipertahankan apa adanya. Menebak
        // satuannya berarti mengarang angka settlement (§149).
        if ($pricingUnitId !== null) {
            $row = array_merge($row, $this->priceLine(
                materialId: $materialId,
                quantityOrdered: $quantityOrdered,
                unitName: $unit,
                unitPrice: $unitPrice,
                pricingUnitId: $pricingUnitId,
            ));
        }

        return $this->create($row);
    }

    /**
     * Hitung nilai komersial satu baris lewat PricingService.
     *
     * Bila konversinya gagal — satuan tidak dikenal, dimensi tak cocok — nilai
     * lama dipertahankan dan kegagalannya dicatat. Pembuatan PO tidak digagalkan
     * oleh masalah master data, tetapi juga tidak menyimpan angka yang mengaku
     * benar padahal belum tentu.
     *
     * Publik karena dipakai dua kali: saat baris PO dibuat (`recordLine()`) dan
     * saat qty-nya DIUBAH selagi PO masih draft (`MaterialOrder::update()`).
     * Sebelumnya penyuntingan tidak menghitung ulang apa pun, sehingga
     * `pricing_qty` dan `unit_price_snapshot` tertinggal pada nilai lama dan
     * PDF menampilkan jumlah yang tidak cocok dengan kuantitasnya sendiri.
     *
     * @return array<string, mixed> kosong bila nilainya tidak dapat dihitung
     */
    public function priceLine(
        int $materialId,
        float $quantityOrdered,
        string $unitName,
        float $unitPrice,
        int $pricingUnitId,
    ): array {
        $unitRow = $unitName === ''
            ? null
            : db_connect()->table('units')->select('id')->where('name', $unitName)->get()->getFirstRow('array');

        if ($unitRow === null) {
            return [];
        }

        try {
            $pricing = \App\Support\ServiceFactory::pricingService();

            return $pricing->toDetailColumns($pricing->quote(
                itemType: \App\Services\UnitConversionService::ITEM_MATERIAL,
                itemId: $materialId,
                qty: $quantityOrdered,
                transactionUnitId: (int) $unitRow['id'],
                unitPrice: $unitPrice,
                pricingUnitId: $pricingUnitId,
            ));
        } catch (\App\Exceptions\BusinessRuleException $e) {
            $this->logger->warning('[Pricing] gagal menghitung nilai baris material order: ' . $e->getMessage(), [
                'material_id'     => $materialId,
                'unit'            => $unitName,
                'pricing_unit_id' => $pricingUnitId,
            ]);

            return [];
        }
    }
}
