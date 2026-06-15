<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\ExcelImportPayload;
use App\Enums\CancelFlag;
use App\Enums\ImportMode;
use App\Enums\LogAction;
use App\Enums\TransactionStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\PricelistExpiredException;
use App\Repositories\MainProductDetailRepository;
use App\Repositories\MaterialOrderDetailRepository;
use App\Repositories\MaterialOrderRepository;
use App\Repositories\MaterialRepository;
use App\Repositories\MaterialTransactionRepository;
use App\Repositories\PricelistRepository;
use App\Repositories\ProductRepository;
use App\Repositories\PurchaseOrderRepository;
use App\Repositories\ProductTransactionRepository;
use App\Repositories\StockReservationRepository;
use App\Repositories\SubconRepository;
use App\Repositories\TransactionDetailRepository;
use App\Repositories\TransactionRepository;
use App\Support\Result;
use Psr\Log\LoggerInterface;
use Throwable;

abstract class AbstractTransactionService extends BaseService
{
    public function __construct(
        protected readonly TransactionRepository $transactionRepository,
        protected readonly TransactionDetailRepository $detailRepository,
        protected readonly ProductTransactionRepository $productTransactionRepository,
        protected readonly MaterialTransactionRepository $materialTransactionRepository,
        protected readonly MaterialOrderRepository $materialOrderRepository,
        protected readonly MaterialOrderDetailRepository $materialOrderDetailRepository,
        protected readonly SubconRepository $subconRepository,
        protected readonly PricelistRepository $pricelistRepository,
        protected readonly ProductRepository $productRepository,
        protected readonly MainProductDetailRepository $mainProductDetailRepository,
        protected readonly MaterialRepository $materialRepository,
        protected readonly StockAllocationService $stockAllocator,
        protected readonly UnitConversionService $unitConverter,
        protected readonly ExcelImportService $excelImportService,
        protected readonly PurchaseOrderRepository $purchaseOrderRepository,
        protected readonly StockReservationRepository $stockReservationRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($logger);
    }

    abstract protected function importMode(): ImportMode;
    abstract protected function finishedMaterialTable(): string;
    abstract protected function transactionFlagValue(): ?int;

    /** Resolve a subcon by import header vendor; mode-specific. */
    abstract protected function resolveSubconForSave(string $vendor): array;

    /** Build the material_transactions.quantity value — mode-specific (Material flow divides by BOM ratio). */
    abstract protected function computeMaterialTransactionQuantity(array $material, array $allocation): float;

    /** Persist an imported transaction (header + details + stock allocation snapshot) inside a single DB transaction. */
    public function saveImported(ExcelImportPayload $payload, int $actorId): Result
    {
        return $this->execute('saveImported', function () use ($payload, $actorId): int {
            return $this->transactionRepository->transaction(function () use ($payload, $actorId): int {
                $vendor = str_replace('_', ' ', $payload->header->vendor);
                $subcon = $this->resolveSubconForSave($vendor);

                $transactionId = $this->insertTransactionHeader($payload, $subcon, $actorId);
                $this->insertTransactionDetails($payload, $transactionId, $actorId);
                $this->snapshotProductAndMaterialTransactions($transactionId);

                $this->audit($actorId, LogAction::CREATE, 'Transaction', ['transaction_id' => $transactionId]);
                return $transactionId;
            });
        });
    }

    /** Generate a material order for shortages on a saved transaction. */
    public function generateMaterialOrder(int $transactionId, int $actorId, array $straightCutProductIds = []): Result
    {
        return $this->execute('generateMaterialOrder', function () use ($transactionId, $actorId, $straightCutProductIds): int {
            $transaction = $this->transactionRepository->findByIdOrFail($transactionId);

            if ($this->transactionFlagValue() !== null) {
                $this->transactionRepository->flagAsMaterial($transactionId);
            }

            return $this->transactionRepository->transaction(function () use ($transactionId, $straightCutProductIds, $actorId, $transaction): int {
                // Idempotent: kalau user re-generate, lepas reservasi lama dulu supaya tidak double-count.
                $this->stockReservationRepository->releaseByTransaction($transactionId, 'regenerate');

                $withDetails = $this->transactionRepository->findWithDetailsOrFail($transactionId);
                $globalStock = $this->stockAllocator->buildGlobalStock($withDetails['details']);

                // Subscribe reservasi aktif milik subcon ini ke globalStock — supaya stok yg sudah
                // di-reserve oleh transaksi lain TIDAK terbaca sebagai available untuk dipotong lagi.
                $subconId = (int) ($withDetails['subcon_id'] ?? 0);
                if ($subconId > 0) {
                    $reservedMap = $this->stockReservationRepository->sumActiveBySubcon($subconId);
                    foreach ($reservedMap as $materialDetailId => $reservedQty) {
                        $key = (string) $materialDetailId;
                        if (isset($globalStock[$key])) {
                            $globalStock[$key] = max($globalStock[$key] - $reservedQty, 0.0);
                        }
                    }
                }

                $cutSet = array_map('intval', $straightCutProductIds);

                foreach ($withDetails['details'] as $detail) {
                    $this->maybeMarkStraightCut($detail, $straightCutProductIds);

                    // Cut-Qty checkbox semantik: cut HANYA bila product_id dicentang user.
                    // Sebelumnya selalu cut (flag straight_cut cuma ditulis ke DB tapi tidak dibaca).
                    $cutStock = in_array((int) ($detail['product_id'] ?? 0), $cutSet, true);

                    foreach ($detail['boms'] as $material) {
                        $key = $this->stockAllocator->materialKey($material);
                        if ($key === null) {
                            continue;
                        }
                        $globalStock[$key] = $this->processMaterialOrderLine(
                            transactionId: $transactionId,
                            detail: $detail,
                            material: $material,
                            availableBefore: $globalStock[$key] ?? 0.0,
                            actorId: $actorId,
                            cutStock: $cutStock,
                        );
                    }
                }

                $this->transactionRepository->updateById($transactionId, [
                    'generate_po_material_subcon_by' => $actorId,
                    'generate_po_material_subcon_at' => date('Y-m-d H:i:s'),
                ]);
                $this->audit($actorId, LogAction::CREATE, 'Material Order', ['transaction_id' => $transactionId]);
                return $transactionId;
            });
        });
    }

    /** Set the subcon-side confirmation status. */
    public function confirmBySubcon(int $transactionId, int $actorId): Result
    {
        return $this->execute('confirmBySubcon', function () use ($transactionId, $actorId): void {
            $this->transactionRepository->updateById($transactionId, [
                'status_sj' => TransactionStatus::CONFIRMED_SUBCON->value,
                'confirm_po_material_subcon_by' => $actorId,
                'confirm_po_material_subcon_at' => date('Y-m-d H:i:s'),
            ]);
            try {
                \App\Support\ServiceFactory::poMaterialPdfService()->saveToFile($transactionId);
            } catch (\Throwable $e) {
                log_message('warning', 'PDF PO Material save failed for transaction ' . $transactionId . ': ' . $e->getMessage());
            }
            $this->audit($actorId, LogAction::APPROVE, 'Transaction.SubconConfirm', ['transaction_id' => $transactionId]);
        });
    }

    /** Set the IRC-side approval status. */
    public function approveByIrc(int $transactionId, int $actorId): Result
    {
        return $this->execute('approveByIrc', function () use ($transactionId, $actorId): void {
            $this->transactionRepository->updateById($transactionId, [
                'status_sj' => TransactionStatus::APPROVED_IRC->value,
                'confirm_po_material_irc_by' => $actorId,
                'confirm_po_material_irc_at' => date('Y-m-d H:i:s'),
            ]);
            try {
                \App\Support\ServiceFactory::poMaterialPdfService()->saveToFile($transactionId);
            } catch (\Throwable $e) {
                log_message('warning', 'PDF PO Material save failed for transaction ' . $transactionId . ': ' . $e->getMessage());
            }
            try {
                \App\Support\ServiceFactory::sjMoPdfService()->saveToFile($transactionId);
            } catch (\Throwable $e) {
                log_message('warning', 'PDF SJ Material Order save failed for transaction ' . $transactionId . ': ' . $e->getMessage());
            }
            $this->audit($actorId, LogAction::APPROVE, 'Transaction.IrcApprove', ['transaction_id' => $transactionId]);
        });
    }

    /** Mark a transaction finished, replenishing stock based on received material orders. */
    public function finishTransaction(int $transactionId, int $actorId, ?string $finishedAt, bool $skipMaterialReconcile = false): Result
    {
        return $this->execute('finishTransaction', function () use ($transactionId, $actorId, $finishedAt, $skipMaterialReconcile): void {
            $this->transactionRepository->transaction(function () use ($transactionId, $actorId, $finishedAt, $skipMaterialReconcile): void {
                if (! $skipMaterialReconcile) {
                    $this->reconcileReceivedMaterials($transactionId);
                }

                $this->transactionRepository->updateById($transactionId, [
                    'status_sj'       => TransactionStatus::FINISHED->value,
                    'finished_irc_by' => $actorId,
                    'finished_irc_at' => $finishedAt ?? date('Y-m-d H:i:s'),
                ]);

                $this->releaseProductTemporaryQuantity($transactionId);
                $this->stockReservationRepository->releaseByTransaction($transactionId, 'finished');
                $this->audit($actorId, LogAction::APPROVE, 'Transaction.Finished', ['transaction_id' => $transactionId]);
            });
        });
    }

    /** Update legacy purchase order header fields (edit form). */
    public function updatePurchaseOrder(int $purchaseOrderId, array $data, int $actorId): Result
    {
        return $this->execute('updatePurchaseOrder', function () use ($purchaseOrderId, $data, $actorId): void {
            $this->purchaseOrderRepository->updateById($purchaseOrderId, $data);
            $this->audit($actorId, LogAction::UPDATE, 'PurchaseOrder', ['purchase_order_id' => $purchaseOrderId]);
        });
    }

    /** Fetch the legacy purchase order with its detailed product rows. */
    public function fetchPurchaseOrderWithDetails(int $purchaseOrderId): Result
    {
        return $this->execute('fetchPurchaseOrderWithDetails', function () use ($purchaseOrderId): array {
            $header  = $this->purchaseOrderRepository->findByIdOrFail($purchaseOrderId);
            $details = $this->purchaseOrderRepository->findDetailsWithProducts($purchaseOrderId);
            return ['transaction' => $header, 'details' => $details];
        });
    }

    /** Soft-cancel a transaction by setting the cancel flag. */
    public function cancelTransaction(int $transactionId, int $actorId): Result
    {
        return $this->execute('cancelTransaction', function () use ($transactionId, $actorId): void {
            $this->transactionRepository->updateById($transactionId, [
                'status_cancel' => CancelFlag::CANCELLED->value,
            ]);
            $this->stockReservationRepository->releaseByTransaction($transactionId, 'cancel');
            $this->audit($actorId, LogAction::REJECT, 'Transaction.Cancel', ['transaction_id' => $transactionId]);
        });
    }

    /** Start production for a transaction (used by the production tracker). */
    public function startProduction(int $transactionId, int $actorId): Result
    {
        return $this->execute('startProduction', function () use ($transactionId, $actorId): void {
            $this->transactionRepository->markProductionStarted($transactionId);
            $this->audit($actorId, LogAction::UPDATE, 'Transaction.Production', ['transaction_id' => $transactionId]);
        });
    }

    /** Delete a transaction and its details inside one DB transaction. */
    public function deleteTransaction(int $transactionId, int $actorId): Result
    {
        return $this->execute('deleteTransaction', function () use ($transactionId, $actorId): void {
            $this->transactionRepository->transaction(function () use ($transactionId): void {
                $this->detailRepository->deleteByTransactionId($transactionId);
                $this->transactionRepository->hardDelete($transactionId);
            });
            $this->audit($actorId, LogAction::DELETE, 'Transaction', ['transaction_id' => $transactionId]);
        });
    }

    private function insertTransactionHeader(ExcelImportPayload $payload, array $subcon, int $actorId): int
    {
        $headerData = $payload->header->toArray() + [
            'created_by'         => $actorId,
            'updated_by'         => $actorId,
            'name_sj'            => '0',
            'status_sj'          => TransactionStatus::DRAFT->value,
            'status_accept_item' => '0',
            'status_production'  => '0',
            'status_fg'          => '0',
            'status_bill'        => '0',
            'subcon_id'          => (int) $subcon['id'],
        ];

        return $this->transactionRepository->create($headerData);
    }

    private function insertTransactionDetails(ExcelImportPayload $payload, int $transactionId, int $actorId): void
    {
        $rows = [];
        foreach ($payload->details as $row) {
            $productSnapshot = $row->product ?? [];
            $rows[] = [
                'transaction_id'  => $transactionId,
                'code'            => $row->productCode,
                'qty'             => (int) $row->qty,
                'description'     => $row->description,
                'total'           => (int) $row->total,
                'balance'         => $row->balance,
                'created_by'      => $actorId,
                'updated_by'      => $actorId,
                'product_id'      => $row->productId ?? 0,
                'product_code'    => $row->productCode,
                'product_name'    => $row->productName,
                'detail'                       => $row->detail,
                'fix_main_bom_id'              => $row->fixMainBomId,
                'fix_main_pricelist_detail_id' => $row->fixMainPricelistDetailId,
                'qty_available'                => (float) ($productSnapshot['quantity'] ?? 0),
            ];
        }

        if ($rows !== []) {
            $this->detailRepository->insertBatch($rows);
        }
    }

    private function snapshotProductAndMaterialTransactions(int $transactionId): void
    {
        $withDetails = $this->transactionRepository->findWithDetailsOrFail($transactionId);
        $globalStock = $this->stockAllocator->buildGlobalStock($withDetails['details']);

        foreach ($withDetails['details'] as $detail) {
            $product = $detail['product'] ?? null;
            if ($product === null) {
                continue;
            }

            $this->guardProductPricelist($product);

            $this->productTransactionRepository->record(
                transactionId: $transactionId,
                productId: (int) $product['id'],
                quantity: 0.0,
                price: (float) ($product['grand_total_price_per_pcs'] ?? 0),
            );

            foreach ($detail['boms'] as $material) {
                $key = $this->stockAllocator->materialKey($material);
                if ($key === null) {
                    continue;
                }
                $globalStock[$key] = $this->snapshotMaterialLine(
                    transactionId: $transactionId,
                    detail: $detail,
                    material: $material,
                    availableBefore: $globalStock[$key] ?? 0.0,
                );
            }
        }
    }

    private function snapshotMaterialLine(int $transactionId, array $detail, array $material, float $availableBefore): float
    {
        // qty_available is the FG stock snapshot at save time — using product['quantity']
        // here would be wrong, because COALESCE(product_transactions.quantity, ...) overrides
        // it to 0 on re-read of an already-saved transaction.
        $needed     = ($detail['qty'] - (float) ($detail['qty_available'] ?? 0)) * (float) $material['material_quantity'];
        $allocation = $this->stockAllocator->computeShortage($availableBefore, $needed);

        $this->materialTransactionRepository->record(
            transactionId: $transactionId,
            materialId: (int) ($material['main_product_detail_id'] ?? $material['material_id'] ?? 0),
            quantity: $this->computeMaterialTransactionQuantity($material, $allocation),
            bomQuantity: (float) $material['material_quantity'],
            price: (float) ($material['grand_total_price_per_pcs'] ?? 0),
        );

        return $allocation['available_after'];
    }

    private function processMaterialOrderLine(int $transactionId, array $detail, array $material, float $availableBefore, int $actorId, bool $cutStock = true): float
    {
        // Convert needed to stock unit FIRST so we compare apples to apples with $availableBefore.
        $qtyAvailable = (float) ($detail['qty_available'] ?? 0);
        $ratio        = $this->unitConverter->pickBomRatio($material);
        $needed_stock = (($detail['qty'] - $qtyAvailable) * (float) $material['material_quantity']) / $ratio;

        if ($cutStock) {
            $allocation      = $this->stockAllocator->computeShortage($availableBefore, $needed_stock);
            $quantityNeeded  = $allocation['needed'];
            $quantityOrdered = $allocation['shortage'];
            $availableAfter  = $allocation['available_after'];
        } else {
            // Cut-Qty checkbox tidak dicentang → pesan full needed_stock, stok gudang subcon tidak terpakai.
            $quantityNeeded  = $needed_stock;
            $quantityOrdered = $needed_stock;
            $availableAfter  = $availableBefore;
        }

        // Pisahkan dua keputusan: buat PO (perlu shortage) vs tulis reservasi (cut dari stok).
        // Reservasi harus tetap ditulis saat stok cukup penuh (full coverage) — kalau tidak,
        // material akan tampak available lagi di preview transaksi lain.
        $cutAmount = $cutStock ? max(0.0, (float) $quantityNeeded - (float) $quantityOrdered) : 0.0;
        $createPo  = $quantityOrdered > 0;

        $materialOrderDetailId = null;
        if ($createPo) {
            $materialOrderId = $this->materialOrderRepository->createPending(
                purchaseOrderId: $transactionId,
                createdBy: $actorId,
                orderDate: date('Y-m-d'),
            );

            $materialOrderDetailId = $this->materialOrderDetailRepository->recordLine(
                materialOrderId: $materialOrderId,
                productId: (int) $detail['product']['id'],
                materialId: (int) $material['material_id'],
                quantityNeeded: $quantityNeeded,
                quantityOrdered: $quantityOrdered,
                totalPrice: $quantityOrdered,
                unit: (string) ($material['unit_name'] ?? ''),
            );
        }

        if ($cutAmount > 0) {
            $this->stockReservationRepository->reserve(
                transactionId: $transactionId,
                materialId: (int) $material['material_id'],
                qty: $cutAmount,
                materialOrderDetailId: $materialOrderDetailId,
            );
        }

        if (! $createPo) {
            return $availableAfter;
        }

        $pricelist = $this->pricelistRepository->findActiveForMaterial(
            materialId: (int) $material['material_id'],
            referenceDate: date('Y-m-d'),
        );

        if ($pricelist !== null) {
            $this->materialTransactionRepository->updatePrice(
                transactionId: $transactionId,
                materialId: (int) $material['material_id'],
                price: (float) ($pricelist['grand_total_price_per_pcs'] ?? 0),
            );
        }

        return $availableAfter;
    }

    private function reconcileReceivedMaterials(int $transactionId): void
    {
        $orders = $this->materialOrderRepository->findOrdersWithDetailsForFinish(
            purchaseOrderId: $transactionId,
            materialJoin: $this->finishedMaterialTable(),
        );

        foreach ($orders as $order) {
            $quantityReceived = (float) $order['mod_quantity_received'];
            $quantityNeeded   = (float) $order['mod_quantity_needed'];
            $materialId       = (int) $order['mod_material_id'];

            if (! empty($order['mod_unit1']) && ! empty($order['mod_unit2'])) {
                $quantityReceived = $this->unitConverter->convertByUnitNames(
                    $quantityReceived,
                    (string) $order['mod_unit1'],
                    (string) $order['mod_unit2'],
                );
            }

            $this->applyReceivedQuantity($materialId, $quantityReceived, $quantityNeeded);
        }
    }

    abstract protected function applyReceivedQuantity(int $materialId, float $quantityReceived, float $quantityNeeded): void;

    private function releaseProductTemporaryQuantity(int $transactionId): void
    {
        // qty_temporary column is deprecated — no-op preserved for upstream caller compatibility.
    }

    private function guardProductPricelist(array $product): void
    {
        if (! array_key_exists('pricelists_code', $product) || $product['pricelists_code'] !== null) {
            return;
        }
        throw PricelistExpiredException::forProduct(
            code: (string) ($product['code'] ?? ''),
            name: (string) ($product['name'] ?? ''),
        );
    }

    private function maybeMarkStraightCut(array $detail, array $straightCutProductIds): void
    {
        if ($straightCutProductIds === []) {
            return;
        }
        $productId = (int) ($detail['product_id'] ?? 0);
        if ($productId !== 0 && in_array($productId, array_map('intval', $straightCutProductIds), true)) {
            $this->detailRepository->markStraightCut((int) $detail['id']);
        }
    }
}
