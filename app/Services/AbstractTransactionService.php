<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\ExcelImportPayload;
use App\Enums\CancelFlag;
use App\Enums\DocumentType;
use App\Enums\ImportMode;
use App\Enums\LogAction;
use App\Enums\TransactionStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\PricelistExpiredException;
use App\Repositories\DeliveryProductDetailRepository;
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
        protected readonly DeliveryProductDetailRepository $deliveryProductDetailRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($logger);
    }

    /** Header material_orders aktif untuk satu siklus generateMaterialOrder (satu header per transaksi). */
    private ?int $currentMaterialOrderId = null;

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

                // §5, §18: subcon tujuan datang dari SEL VENDOR di dalam berkas
                // Excel. Bagi pengguna pemberi kerja itu memang wajar — §18
                // menyatakan schedule dibuat oleh PT IRC untuk subcon mana pun.
                //
                // Bagi pengguna subcon, tidak: tanpa pemeriksaan ini ia dapat
                // menerbitkan schedule ATAS NAMA subcon lain hanya dengan
                // menyunting satu sel, dan schedule adalah akar seluruh
                // permintaan material dan kewajiban produksi.
                \App\Support\ServiceFactory::companyScopeService()
                    ->assertSubcon((int) $subcon['id']);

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
            $this->guardNotCancelled($transaction);
            $this->guardStatus($transaction, TransactionStatus::DRAFT, 'Generate PO Material');
            $this->guardOthersMaterialsArePriced($transactionId);

            if ($this->transactionFlagValue() !== null) {
                $this->transactionRepository->flagAsMaterial($transactionId);
            }

            return $this->transactionRepository->transaction(function () use ($transactionId, $straightCutProductIds, $actorId, $transaction): int {
                // Idempotent: kalau user re-generate, lepas reservasi lama dan hapus baris PO auto lama
                // supaya tidak double-count / duplikat. Baris manual (Others Material) dipertahankan.
                $this->stockReservationRepository->releaseByTransaction($transactionId, 'regenerate');
                $this->materialOrderDetailRepository->deleteAutoByTransaction($transactionId);
                // Bersihkan header kosong (termasuk sisa generate lama 1-header-per-material).
                $this->materialOrderRepository->deleteEmptyByTransaction($transactionId);

                // Satu header material_orders per transaksi: reuse yang sudah ada (mis. dari baris manual),
                // atau dibuat lazily saat ada baris PO pertama (lihat processMaterialOrderLine).
                $this->currentMaterialOrderId = $this->materialOrderRepository->findHeaderIdByTransaction($transactionId);

                $withDetails = $this->transactionRepository->findWithDetailsOrFail($transactionId);
                // Pakai stok live dengan FOR UPDATE lock — mencegah race condition concurrent generate.
                $globalStock = $this->stockAllocator->buildLiveStock($withDetails['details'], withLock: true);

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

                // FG yang sudah diproduksi lewat checkup untuk transaksi ini (per product_id).
                // Dipakai di processMaterialOrderLine() agar tidak meminjam FG transaksi lain.
                $checkupFgMap = $this->loadCheckupFgByTransaction($transactionId);

                foreach ($withDetails['details'] as $detail) {
                    $detail['fg_from_checkup'] = (float) ($checkupFgMap[(int)($detail['product_id'] ?? 0)] ?? 0.0);
                    $this->maybeMarkStraightCut($detail, $straightCutProductIds);

                    // Cut-Qty checkbox semantik: cut HANYA bila product_id dicentang user.
                    // Sebelumnya selalu cut (flag straight_cut cuma ditulis ke DB tapi tidak dibaca).
                    $cutStock = in_array((int) ($detail['product_id'] ?? 0), $cutSet, true);

                    // Gabungkan baris BOM yang menunjuk material yang sama dalam satu FG menjadi satu
                    // entri agar tidak menghasilkan >1 baris PO untuk kombinasi (FG + material) yang
                    // sama — selaras dengan aturan "satu baris per (FG + material)" dan unique index
                    // di material_order_details.
                    $aggregatedBoms = $this->aggregateBomsByMaterial($detail['boms']);

                    foreach ($aggregatedBoms as $material) {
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

                // Others Material ikut mengurangi stok — diperlakukan seperti order material biasa.
                // Baris manual tidak lewat loop BOM di atas, jadi reservasikan qty penuh atas material_id-nya
                // di sini. Idempotent: reservasi lama transaksi ini sudah dilepas di awal (releaseByTransaction).
                foreach ($this->materialOrderRepository->findOrdersByTransaction($transactionId) as $othersOrder) {
                    if (! db_bool($othersOrder['is_others_material'] ?? null)) {
                        continue;
                    }
                    $othersMaterialId = (int) ($othersOrder['material_id'] ?? 0);
                    $othersQty        = (float) ($othersOrder['quantity_ordered'] ?? 0);
                    if ($othersMaterialId <= 0 || $othersQty <= 0) {
                        continue;
                    }
                    $this->stockReservationRepository->reserve(
                        transactionId: $transactionId,
                        materialId: $othersMaterialId,
                        qty: $othersQty,
                        materialOrderDetailId: (int) ($othersOrder['mod_id'] ?? 0),
                    );
                    $othersKey = (string) $othersMaterialId;
                    if (isset($globalStock[$othersKey])) {
                        $globalStock[$othersKey] = max($globalStock[$othersKey] - $othersQty, 0.0);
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
            $tx = $this->transactionRepository->findByIdOrFail($transactionId);
            $this->guardNotCancelled($tx);
            $this->guardStatus($tx, TransactionStatus::DRAFT, 'Konfirmasi Subcon');

            $this->transactionRepository->transaction(function () use ($transactionId, $actorId): void {
                $this->transactionRepository->updateById($transactionId, [
                    'status_sj'                    => TransactionStatus::FINISHED->value,
                    'confirm_po_material_subcon_by' => $actorId,
                    'confirm_po_material_subcon_at' => date('Y-m-d H:i:s'),
                    'finished_irc_by'              => $actorId,
                    'finished_irc_at'              => date('Y-m-d H:i:s'),
                ]);

                try {
                    \App\Support\ServiceFactory::poMaterialPdfService()->saveToFile($transactionId);
                } catch (\Throwable $e) {
                    log_message('warning', 'PDF PO Material save failed for transaction ' . $transactionId . ': ' . $e->getMessage());
                }

                $materialOrders = $this->materialOrderRepository->findOrdersByTransaction($transactionId);
                if (!empty($materialOrders)) {
                    try {
                        $deliveryMaterialModel       = new \App\Models\DeliveryMaterialModel();
                        $deliveryMaterialDetailModel = new \App\Models\DeliveryMaterialDetailModel();
                        $deliveryId = $deliveryMaterialModel->insert([
                            'date'           => date('Y-m-d'),
                            'transaction_id' => $transactionId,
                            'status'         => 'pending',
                        ]);
                        if (!$deliveryId) {
                            log_message('error', 'Delivery material insert failed for transaction ' . $transactionId . ': ' . json_encode($deliveryMaterialModel->errors()));
                        } else {
                            \App\Support\ServiceFactory::documentReferenceService()->link(
                                sourceType: DocumentType::TRANSACTION,
                                sourceId: $transactionId,
                                targetType: DocumentType::DELIVERY_MATERIAL,
                                targetId: (int) $deliveryId,
                                actorId: $actorId,
                            );

                            foreach ($materialOrders as $order) {
                                if (db_bool($order['is_manual'] ?? null) || db_bool($order['is_others_material'] ?? null)) {
                                    continue;
                                }
                                $materialId = (int) ($order['material_id'] ?? 0);
                                if ($materialId === 0) {
                                    continue;
                                }
                                $deliveryMaterialDetailModel->insert([
                                    'delivery_material_id' => $deliveryId,
                                    'material_id'          => $materialId,
                                    'transaction_id'       => $transactionId,
                                    'qty'                  => (float) $order['quantity_ordered'],
                                    'qty_received'         => 0,
                                    'price'                => 0,
                                    'price_service'        => 0,
                                ]);
                            }
                        }
                    } catch (\Throwable $e) {
                        log_message('error', 'Auto-create delivery material failed for transaction ' . $transactionId . ': ' . $e->getMessage());
                    }
                }

                $this->releaseProductTemporaryQuantity($transactionId);
                $this->stockReservationRepository->releaseByTransaction($transactionId, 'finished');
                $this->audit($actorId, LogAction::APPROVE, 'Transaction.SubconConfirm', ['transaction_id' => $transactionId]);
            });
        });
    }

    /** Set the IRC-side approval status. Alur selesai di sini — penjahit hanya lihat PDF PO. */
    public function approveByIrc(int $transactionId, int $actorId): Result
    {
        return $this->execute('approveByIrc', function () use ($transactionId, $actorId): void {
            $tx = $this->transactionRepository->findByIdOrFail($transactionId);
            $this->guardNotCancelled($tx);
            $this->guardStatus($tx, TransactionStatus::CONFIRMED_SUBCON, 'Approve IRC');

            $this->transactionRepository->updateById($transactionId, [
                'status_sj'                  => TransactionStatus::APPROVED_IRC->value,
                'confirm_po_material_irc_by' => $actorId,
                'confirm_po_material_irc_at' => date('Y-m-d H:i:s'),
            ]);
            try {
                \App\Support\ServiceFactory::poMaterialPdfService()->saveToFile($transactionId);
            } catch (\Throwable $e) {
                log_message('warning', 'PDF PO Material save failed for transaction ' . $transactionId . ': ' . $e->getMessage());
            }
            $materialOrders = $this->materialOrderRepository->findOrdersByTransaction($transactionId);
            if (!empty($materialOrders)) {
                try {
                    $deliveryMaterialModel       = new \App\Models\DeliveryMaterialModel();
                    $deliveryMaterialDetailModel = new \App\Models\DeliveryMaterialDetailModel();
                    $deliveryId = $deliveryMaterialModel->insert([
                        'date'           => date('Y-m-d'),
                        'transaction_id' => $transactionId,
                        'status'         => 'pending',
                    ]);
                    if (!$deliveryId) {
                        log_message('error', 'Delivery material insert failed for transaction ' . $transactionId . ': ' . json_encode($deliveryMaterialModel->errors()));
                    } else {
                        \App\Support\ServiceFactory::documentReferenceService()->link(
                            sourceType: DocumentType::TRANSACTION,
                            sourceId: $transactionId,
                            targetType: DocumentType::DELIVERY_MATERIAL,
                            targetId: (int) $deliveryId,
                            actorId: $actorId,
                        );

                        foreach ($materialOrders as $order) {
                            // Skip baris Others Material (manual) — material_id NULL dan tidak ikut stok.
                            if (db_bool($order['is_manual'] ?? null) || db_bool($order['is_others_material'] ?? null)) {
                                continue;
                            }
                            $materialId = (int) ($order['material_id'] ?? 0);
                            if ($materialId === 0) {
                                continue;
                            }

                            // Selalu simpan qty dalam base unit (quantity_ordered = base unit).
                            // quantity_ordered2 hanya untuk display — tidak dipakai untuk delivery.
                            $qty = (float) $order['quantity_ordered'];

                            $deliveryMaterialDetailModel->insert([
                                'delivery_material_id' => $deliveryId,
                                'material_id'          => $materialId,
                                'transaction_id'       => $transactionId,
                                'qty'                  => $qty,
                                'qty_received'         => 0,
                                'price'                => 0,
                                'price_service'        => 0,
                            ]);
                        }
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Auto-create delivery material failed for transaction ' . $transactionId . ': ' . $e->getMessage());
                }
            }
            $this->audit($actorId, LogAction::APPROVE, 'Transaction.IrcApprove', ['transaction_id' => $transactionId]);
        });
    }

    /** Mark a transaction finished, replenishing stock based on received material orders. */
    public function finishTransaction(int $transactionId, int $actorId, ?string $finishedAt, bool $skipMaterialReconcile = false): Result
    {
        return $this->execute('finishTransaction', function () use ($transactionId, $actorId, $finishedAt, $skipMaterialReconcile): void {
            $tx = $this->transactionRepository->findByIdOrFail($transactionId);
            $this->guardNotCancelled($tx);
            // Boleh finish dari APPROVED_IRC (2 — data lama) atau FINISHED (3 retry). Status 1 tidak dipakai lagi.
            if (! in_array((int) ($tx['status_sj'] ?? 0), [
                TransactionStatus::APPROVED_IRC->value,
                TransactionStatus::FINISHED->value,
            ], true)) {
                throw BusinessRuleException::ruleViolation('Finish Transaction hanya dapat dilakukan setelah PO Material disimpan.', ['transaction_id' => $transactionId]);
            }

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
            // §19: pembatalan hanya wajar bila belum ada transaksi hilir yang
            // berarti. Begitu produksi tercatat atau FG sudah diterima baik,
            // membatalkan akan menghapus fakta yang sudah terjadi — §19 meminta
            // koreksinya lewat revisi, bukan void.
            \App\Support\ServiceFactory::scheduleLifecycleService()->assertVoidable($transactionId);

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

    /** Soft-delete a transaction (sets deleted_at, details preserved). */
    public function softDeleteTransaction(int $transactionId, int $actorId): Result
    {
        return $this->execute('softDeleteTransaction', function () use ($transactionId, $actorId): void {
            $this->transactionRepository->softDelete($transactionId);
            $this->audit($actorId, LogAction::DELETE, 'Transaction.SoftDelete', ['transaction_id' => $transactionId]);
        });
    }

    /** Restore a soft-deleted transaction (clears deleted_at). */
    public function restoreTransaction(int $transactionId, int $actorId): Result
    {
        return $this->execute('restoreTransaction', function () use ($transactionId, $actorId): void {
            $this->transactionRepository->restore($transactionId);
            $this->audit($actorId, LogAction::UPDATE, 'Transaction.Restore', ['transaction_id' => $transactionId]);
        });
    }

    /**
     * Hard-delete a transaction and its details inside one DB transaction.
     *
     * §19, §66, §73: hanya untuk schedule yang belum menurunkan apa pun.
     * Begitu ada dokumen hilir, penghapusannya ditolak — lihat
     * `ScheduleLifecycleService::assertHardDeletable()` untuk alasannya.
     */
    public function deleteTransaction(int $transactionId, int $actorId): Result
    {
        return $this->execute('deleteTransaction', function () use ($transactionId, $actorId): void {
            \App\Support\ServiceFactory::scheduleLifecycleService()->assertHardDeletable($transactionId);

            $this->transactionRepository->transaction(function () use ($transactionId): void {
                // Baris milik schedule ini sendiri ikut terangkat. Meninggalkannya
                // berarti membuat baris menggantung yang tidak dapat lagi
                // ditindaklanjuti siapa pun — ketiganya ber-`transaction_id`
                // NOT NULL dan tidak punya arti tanpa induknya.
                $db = db_connect();
                foreach (['transaction_detail_bom_snapshots', 'material_transactions', 'product_transactions'] as $table) {
                    if ($db->tableExists($table)) {
                        $db->table($table)->where('transaction_id', $transactionId)->delete();
                    }
                }

                $this->detailRepository->deleteByTransactionId($transactionId);
                $this->transactionRepository->hardDelete($transactionId);
            });
            $this->audit($actorId, LogAction::DELETE, 'Transaction', ['transaction_id' => $transactionId]);
        });
    }

    private function insertTransactionHeader(ExcelImportPayload $payload, array $subcon, int $actorId): int
    {
        // Snapshot subcon utama saat ini → dokumen PDF transaksi ini terkunci ke subcon ini
        $mainSubcon = (new \App\Models\SubconModel())->getMain();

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
            'main_subcon_id'     => $mainSubcon ? (int) $mainSubcon['id'] : null,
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
            $this->snapshotBomRequirements($transactionId);
        }
    }

    /**
     * Bekukan angka BOM pada baris schedule yang baru dibuat (§16, §68, §90).
     *
     * `fix_main_bom_id` menyematkan BOM mana yang dipakai, tetapi yang
     * menentukan hasil perhitungan adalah ANGKA komponennya. Tanpa snapshot,
     * menyunting satu komponen akan mengubah kebutuhan material schedule yang
     * sudah berjalan.
     *
     * Dipanggil SETELAH `insertBatch()` karena batch tidak mengembalikan id per
     * baris; barisnya dibaca kembali dari database. `snapshot()` sendiri
     * idempotent, sehingga pemanggilan ulang tidak menggandakan maupun menimpa —
     * yang pertama tercatat itulah yang berlaku.
     *
     * Kegagalan di sini TIDAK menggagalkan pembuatan schedule: snapshot adalah
     * jaring pengaman, dan kehilangannya lebih baik daripada menggagalkan
     * import yang datanya sudah benar. Kegagalannya dicatat agar terlihat, dan
     * `BomRevisionService::driftFor()` tetap dapat menemukannya.
     */
    private function snapshotBomRequirements(int $transactionId): void
    {
        try {
            $rows = \Config\Database::connect()->table('transaction_details')
                ->select('id, fix_main_bom_id')
                ->where('transaction_id', $transactionId)
                ->where('fix_main_bom_id IS NOT NULL', null, false)
                ->get()->getResultArray();

            $service = \App\Support\ServiceFactory::bomRevisionService();

            foreach ($rows as $row) {
                $service->snapshot((int) $row['id'], (int) $row['fix_main_bom_id']);
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                '[BOM] Gagal membekukan kebutuhan BOM untuk transaksi ' . $transactionId . ': ' . $e->getMessage(),
            );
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
        //
        // Konversi ke base unit (stock unit) dengan dibagi ratio agar konsisten dengan
        // material_order_details.quantity_needed yang juga dalam base unit.
        $ratio      = $this->unitConverter->pickBomRatio($material);
        $needed     = (($detail['qty'] - (float) ($detail['qty_available'] ?? 0)) * (float) $material['material_quantity']) / $ratio;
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

    /**
     * Gabungkan baris BOM dengan material yang sama (material key sama) menjadi satu entri,
     * menjumlahkan material_quantity (kebutuhan per FG). Entri pertama dipakai sebagai
     * representasi unit/harga; penjumlahan material_quantity akurat saat unit sama (kasus
     * normal) dan tetap menghasilkan satu baris saat unit berbeda. Entri tanpa material key
     * dibiarkan apa adanya (akan di-skip di loop utama).
     *
     * @param array<int, array<string, mixed>> $boms
     * @return array<int, array<string, mixed>>
     */
    private function aggregateBomsByMaterial(array $boms): array
    {
        $merged      = [];
        $unmergeable = [];
        foreach ($boms as $material) {
            $key = $this->stockAllocator->materialKey($material);
            if ($key === null) {
                $unmergeable[] = $material;
                continue;
            }
            if (isset($merged[$key])) {
                $merged[$key]['material_quantity'] =
                    (float) ($merged[$key]['material_quantity'] ?? 0)
                    + (float) ($material['material_quantity'] ?? 0);
            } else {
                $merged[$key] = $material;
            }
        }

        return array_merge(array_values($merged), $unmergeable);
    }

    private function processMaterialOrderLine(int $transactionId, array $detail, array $material, float $availableBefore, int $actorId, bool $cutStock = true): float
    {
        // FG yang tersedia untuk transaksi ini (transaction-scoped, bukan global live stock).
        // Pakai snapshot saat import + FG yang diproduksi checkup milik transaksi ini.
        // Tidak pakai main_product_details.quantity (live global) karena bisa include FG transaksi lain
        // yang menyebabkan under-order. fgDelivered adalah subset dari kedua komponen ini sehingga
        // tidak perlu ditambahkan tersendiri (menghindari double-count).
        $fgInStock    = (float) ($detail['qty_available'] ?? 0)       // snapshot saat import
                      + (float) ($detail['fg_from_checkup'] ?? 0.0);  // QC-passed untuk tx ini

        $qtyAvailable = $fgInStock;

        $ratio        = $this->unitConverter->pickBomRatio($material);
        $needed_stock = (($detail['qty'] - $qtyAvailable) * (float) $material['material_quantity']) / $ratio;

        // Selalu hitung shortage — quantity_ordered = shortage, bukan full needed.
        // cutStock hanya mengontrol apakah stok gudang di-consume (availableAfter berkurang) dan di-reserve.
        $allocation      = $this->stockAllocator->computeShortage($availableBefore, $needed_stock);
        $quantityNeeded  = $allocation['needed'];
        $quantityOrdered = $allocation['shortage'];
        $availableAfter  = $cutStock
            ? $allocation['available_after']   // stok dikurangi jika Cut Qty dicentang
            : $availableBefore;                // stok tidak disentuh jika tidak dicentang

        // Pisahkan dua keputusan: buat PO (perlu shortage) vs tulis reservasi (cut dari stok).
        // Reservasi harus tetap ditulis saat stok cukup penuh (full coverage) — kalau tidak,
        // material akan tampak available lagi di preview transaksi lain.
        $cutAmount = $cutStock ? max(0.0, (float) $quantityNeeded - (float) $quantityOrdered) : 0.0;
        $createPo  = $quantityOrdered > 0;

        // Ambil harga aktif sebelum recordLine agar total_price langsung benar.
        $pricelist = $this->pricelistRepository->findActiveForMaterial(
            materialId: (int) $material['material_id'],
            referenceDate: date('Y-m-d'),
        );
        $unitPrice = (float) ($pricelist['grand_total_price_per_pcs'] ?? 0);

        // §12 (temuan audit C-01): nilai komersial hanya benar bila kuantitas
        // dikonversi lebih dulu ke SATUAN HARGA. `quantity_ordered` berada dalam
        // satuan stok material, sedangkan harga pricelist punya satuannya
        // sendiri — dan satuan itu baru bisa dinyatakan sejak kolom
        // `pricelists.pricing_unit_id` ada.
        //
        // Selama kolom itu belum diisi, satuan harga TIDAK DAPAT DIKETAHUI.
        // Menebaknya berarti mengarang angka yang dipakai untuk settlement,
        // yang justru dilarang §149.
        $pricingUnitId = isset($pricelist['pricing_unit_id']) && $pricelist['pricing_unit_id'] !== null
            ? (int) $pricelist['pricing_unit_id']
            : null;

        // Dulu keadaan ini hanya DICATAT KE LOG lalu perhitungannya diteruskan
        // tanpa konversi. Log tidak dibaca siapa pun saat merilis schedule,
        // sementara angkanya berjalan terus ke PO material dan ke settlement
        // (§27) — untuk harga Rp20.000/KG pada pesanan 500 GRAM, selisihnya
        // seribu kali. Peringatan yang tidak menghentikan apa-apa bukan
        // penjagaan; ia hanya membuat kekeliruannya terdokumentasi.
        //
        // Sekarang ditolak, dengan kalimat yang sama seperti yang sudah
        // dilempar `PricingService::quote()` — supaya kedua jalur menolak karena
        // alasan yang sama dan operator membaca hal yang sama, dari mana pun ia
        // datang.
        //
        // Harga NOL tetap lewat: baris tanpa harga tidak punya subtotal yang
        // dapat keliru, dan menolaknya akan mengunci perencanaan material yang
        // memang belum berharga.
        if ($pricingUnitId === null && $unitPrice > 0.0) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Harga material "%s" belum memiliki satuan, sehingga nilainya tidak dapat '
                    . 'dihitung dengan benar. Tetapkan satuan harga pada pricelist terlebih dahulu.',
                    (string) ($material['material_name'] ?? ('#' . (int) $material['material_id'])),
                ),
                context: [
                    'material_id'  => (int) $material['material_id'],
                    'pricelist_id' => $pricelist['id'] ?? null,
                    'unit_stok'    => $material['unit_name'] ?? null,
                ],
            );
        }

        $materialOrderDetailId = null;
        if ($createPo) {
            // Satu header per transaksi: buat sekali (lazy) lalu reuse untuk semua baris material.
            if ($this->currentMaterialOrderId === null) {
                $this->currentMaterialOrderId = $this->materialOrderRepository->createPending(
                    purchaseOrderId: $transactionId,
                    createdBy: $actorId,
                    orderDate: date('Y-m-d'),
                );

                // §63, §64: relasi dicatat saat dokumennya terbit, bukan
                // disimpulkan belakangan dari kolom yang bisa saja dikosongkan
                // ketika sumbernya lebih dari satu.
                \App\Support\ServiceFactory::documentReferenceService()->link(
                    sourceType: DocumentType::TRANSACTION,
                    sourceId: $transactionId,
                    targetType: DocumentType::MATERIAL_ORDER,
                    targetId: $this->currentMaterialOrderId,
                    actorId: $actorId,
                );
            }
            $materialOrderId = $this->currentMaterialOrderId;

            $unit1 = (string) ($material['unit_name']     ?? '');
            $unit2 = (string) ($material['bom_unit_name'] ?? '');
            $materialOrderDetailId = $this->materialOrderDetailRepository->recordLine(
                materialOrderId: $materialOrderId,
                productId: (int) $detail['product']['id'],
                materialId: (int) $material['material_id'],
                quantityNeeded: $quantityNeeded,
                quantityOrdered: $quantityOrdered,
                unit: $unit1,
                unitPrice: $unitPrice,
                unitStock: $unit1 ?: null,
                unit2: ($unit2 !== '' && $unit2 !== $unit1) ? $unit2 : '',
                fgOrderedQty: (float) ($detail['qty'] ?? 0),
                bomPerFg: (float) ($material['material_quantity'] ?? 0),
                pricingUnitId: $pricingUnitId,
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

        if ($pricelist !== null) {
            $this->materialTransactionRepository->updatePrice(
                transactionId: $transactionId,
                materialId: (int) $material['material_id'],
                price: $unitPrice,
            );
        }

        return $availableAfter;
    }

    private function loadCheckupFgByTransaction(int $transactionId): array
    {
        $rows = \Config\Database::connect()
            ->table('checkups')
            ->select('product_id, COALESCE(SUM(total_ok3), 0) as fg_total')
            ->where('transaction_id', $transactionId)
            ->where('status', 3)
            ->groupBy('product_id')
            ->get()->getResultArray();
        return array_column($rows, 'fg_total', 'product_id');
    }

    private function reconcileReceivedMaterials(int $transactionId): void
    {
        $orders = $this->materialOrderRepository->findOrdersWithDetailsForFinish(
            purchaseOrderId: $transactionId,
            materialJoin: $this->finishedMaterialTable(),
        );

        foreach ($orders as $order) {
            // Baris manual (Others Material) tidak ikut perhitungan/pengurangan stok
            if (db_bool($order['mod_is_manual'] ?? null)) {
                continue;
            }

            $quantityReceived = (float) $order['mod_quantity_received'];
            $quantityNeeded   = (float) $order['mod_quantity_needed'];
            $materialId       = (int) $order['mod_material_id'];

            // quantity_received tersimpan dalam unit kirim (unit2 / display unit).
            // Harus dikonversi FROM unit2 TO unit1 (base/stock unit) sebelum update stok.
            // Jika unit2 kosong atau sama dengan unit1, tidak perlu konversi.
            $unit1 = (string) ($order['mod_unit1'] ?? '');
            $unit2 = (string) ($order['mod_unit2'] ?? '');
            if ($unit2 !== '' && $unit1 !== '' && $unit1 !== $unit2) {
                $quantityReceived = $this->unitConverter->convertByUnitNames(
                    $quantityReceived,
                    $unit2,  // FROM delivery/display unit
                    $unit1,  // TO base/stock unit
                );
            }

            $this->applyReceivedQuantity(
                $materialId,
                $quantityReceived,
                $quantityNeeded,
                $transactionId,
                (int) ($order['mod_id'] ?? 0) ?: null,
            );
        }
    }

    /**
     * @param int      $transactionId          dokumen penyebab mutasi (§59, §63)
     * @param int|null $materialOrderDetailId  baris dokumen penyebabnya
     */
    abstract protected function applyReceivedQuantity(
        int $materialId,
        float $quantityReceived,
        float $quantityNeeded,
        int $transactionId,
        ?int $materialOrderDetailId,
    ): void;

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

    /** Lempar exception jika transaksi sudah dibatalkan. */
    private function guardNotCancelled(array $transaction): void
    {
        if ((int) ($transaction['status_cancel'] ?? 0) === CancelFlag::CANCELLED->value) {
            throw BusinessRuleException::ruleViolation(
                'Transaksi ini sudah dibatalkan dan tidak dapat diproses lebih lanjut.',
                ['transaction_id' => $transaction['id'] ?? null],
            );
        }
    }

    /** Lempar exception jika status_sj transaksi tidak sesuai yang diharapkan. */
    private function guardStatus(array $transaction, TransactionStatus $expected, string $action): void
    {
        $current = (int) ($transaction['status_sj'] ?? -1);
        if ($current !== $expected->value) {
            throw BusinessRuleException::ruleViolation(
                sprintf('%s hanya dapat dilakukan saat status "%s" (saat ini: %d).', $action, $expected->label(), $current),
                ['transaction_id' => $transaction['id'] ?? null, 'expected' => $expected->value, 'current' => $current],
            );
        }
    }

    /**
     * PO Material tidak terbit selama masih ada Others Material tanpa harga
     * (§4, §12, §27).
     *
     * Baris Others boleh dicatat penjahit sebelum harganya ada — itu kebutuhan
     * yang memang sudah ia ketahui, dan menahannya hanya memperlambat produksi.
     * Yang tidak boleh adalah DOKUMEN KOMERSIALNYA terbit membawa nilai yang
     * belum ditentukan siapa pun: PO material mengalir ke settlement, dan nol
     * yang terlihat sah jauh lebih sulit ditemukan daripada penolakan.
     *
     * Penandanya `unit_price_snapshot IS NULL` — bukan `unit_price = 0`, karena
     * kolom itu NOT NULL DEFAULT 0 dan tidak dapat membedakan "nol" dari "belum
     * ditentukan".
     *
     * Diletakkan di service, bukan di controller: kedua pintu masuknya
     * (`Transaction::createMaterialOrderManual()` dan
     * `TransactionMaterial::create()`) melewati method yang sama, dan penjagaan
     * yang hanya berdiri di satu pintu bukan penjagaan.
     */
    private function guardOthersMaterialsArePriced(int $transactionId): void
    {
        $rows = db_connect()->table('material_order_details mod')
            ->select('mod.material_name')
            ->join('material_orders mo', 'mo.id = mod.material_order_id')
            ->where('mo.purchase_order_id', $transactionId)
            ->where('mod.is_others_material', true)
            ->where('mod.unit_price_snapshot', null)
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return;
        }

        $names = array_values(array_unique(array_map(
            static fn (array $r): string => (string) ($r['material_name'] ?? '(tanpa nama)'),
            $rows,
        )));

        throw BusinessRuleException::ruleViolation(
            sprintf(
                'PO Material belum dapat diterbitkan: %s belum punya harga. '
                . 'Harganya ditetapkan PT IRC lewat tombol "Isi Harga" pada baris tersebut.',
                implode(', ', $names),
            ),
            ['transaction_id' => $transactionId, 'unpriced' => $names],
        );
    }
}
