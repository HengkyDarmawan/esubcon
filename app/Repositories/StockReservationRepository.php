<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\StockReservationModel;
use Psr\Log\LoggerInterface;

final class StockReservationRepository extends BaseRepository
{
    public function __construct(StockReservationModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'StockReservation';
    }

    /** Buat reservasi aktif untuk 1 material di 1 transaksi. */
    public function reserve(int $transactionId, int $materialId, float $qty, ?int $materialOrderDetailId = null): int
    {
        return $this->create([
            'material_id'              => $materialId,
            'transaction_id'           => $transactionId,
            'material_order_detail_id' => $materialOrderDetailId,
            'qty_reserved'             => $qty,
            'status'                   => 'active',
        ]);
    }

    /** Tutup semua reservasi aktif untuk 1 transaksi. Return jumlah row yang berubah. */
    public function releaseByTransaction(int $transactionId, string $reason): int
    {
        return $this->safeCall(
            operation: 'releaseByTransaction',
            callback: function () use ($transactionId, $reason): int {
                $now = date('Y-m-d H:i:s');
                $this->model
                    ->where('transaction_id', $transactionId)
                    ->where('status', 'active')
                    ->set([
                        'status'          => 'released',
                        'released_reason' => $reason,
                        'released_at'     => $now,
                        'updated_at'      => $now,
                    ])
                    ->update();
                return (int) $this->db()->affectedRows();
            },
            context: ['transaction_id' => $transactionId, 'reason' => $reason],
        );
    }

    /**
     * Partial release untuk 1 (transaction, material).
     * Decrement qty_reserved sebanyak min($maxQty, sisa aktif). Bila qty_reserved jatuh ke 0 → status='released'.
     * Return qty yang benar-benar dilepas (bisa < $maxQty kalau reservasi kurang).
     */
    public function releaseByMaterial(int $transactionId, int $materialId, float $maxQty, string $reason): float
    {
        if ($maxQty <= 0) {
            return 0.0;
        }

        return $this->transaction(function () use ($transactionId, $materialId, $maxQty, $reason): float {
            $rows = $this->model
                ->where('transaction_id', $transactionId)
                ->where('material_id', $materialId)
                ->where('status', 'active')
                ->orderBy('id', 'ASC')
                ->findAll();

            $remaining = $maxQty;
            $totalReleased = 0.0;
            $now = date('Y-m-d H:i:s');

            foreach ($rows as $row) {
                if ($remaining <= 0) {
                    break;
                }
                $current = (float) $row['qty_reserved'];
                $take = min($current, $remaining);
                $newQty = $current - $take;

                if ($newQty <= 0) {
                    $this->model->update((int) $row['id'], [
                        'qty_reserved'    => 0,
                        'status'          => 'released',
                        'released_reason' => $reason,
                        'released_at'     => $now,
                    ]);
                } else {
                    $this->model->update((int) $row['id'], [
                        'qty_reserved' => $newQty,
                    ]);
                }

                $totalReleased += $take;
                $remaining     -= $take;
            }

            return $totalReleased;
        });
    }

    /** Total reservasi aktif untuk 1 material. */
    public function sumActiveByMaterial(int $materialId): float
    {
        return $this->safeCall(
            operation: 'sumActiveByMaterial',
            callback: function () use ($materialId): float {
                $row = $this->model
                    ->selectSum('qty_reserved', 'total')
                    ->where('material_id', $materialId)
                    ->where('status', 'active')
                    ->first();
                return (float) ($row['total'] ?? 0);
            },
            context: ['material_id' => $materialId],
        );
    }

    /**
     * Bulk: untuk semua material milik 1 subcon, return map [material_id => total_active_qty].
     * Material id di sini = main_product_details.id (record subcon-spesifik).
     * Optional $excludeTransactionId mengabaikan reservasi milik transaksi tertentu (mis. saat preview transaksi itu sendiri).
     */
    public function sumActiveBySubcon(int $subconId, ?int $excludeTransactionId = null): array
    {
        return $this->safeCall(
            operation: 'sumActiveBySubcon',
            callback: function () use ($subconId, $excludeTransactionId): array {
                $builder = $this->db()->table('stock_reservations sr')
                    ->select('sr.material_id, SUM(sr.qty_reserved) AS total')
                    ->join('main_product_details mpd', 'mpd.id = sr.material_id', 'inner')
                    ->where('mpd.subcon_id', $subconId)
                    ->where('sr.status', 'active');
                if ($excludeTransactionId !== null) {
                    $builder->where('sr.transaction_id !=', $excludeTransactionId);
                }
                $builder->groupBy('sr.material_id');

                $rows = $builder->get()->getResultArray();
                $out  = [];
                foreach ($rows as $r) {
                    $out[(int) $r['material_id']] = (float) $r['total'];
                }
                return $out;
            },
            context: ['subcon_id' => $subconId, 'exclude_transaction_id' => $excludeTransactionId],
        );
    }
}
