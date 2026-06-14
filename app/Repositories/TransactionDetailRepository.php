<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\TransactionDetail;
use Psr\Log\LoggerInterface;

final class TransactionDetailRepository extends BaseRepository
{
    public function __construct(TransactionDetail $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'TransactionDetail';
    }

    /** Batch insert detail rows in a single statement. */
    public function insertBatch(array $rows): int
    {
        return (int) $this->safeCall(
            operation: 'insertBatch',
            callback: fn (): int|false => $this->model->insertBatch($rows),
            context: ['count' => count($rows)],
        );
    }

    /** Fetch all details by parent transaction id. */
    public function findByTransactionId(int $transactionId): array
    {
        return $this->safeCall(
            operation: 'findByTransactionId',
            callback: fn (): array => $this->model
                ->where('transaction_id', $transactionId)
                ->findAll(),
            context: ['transaction_id' => $transactionId],
        );
    }

    /** Hard delete all details for a transaction (called before deleting parent). */
    public function deleteByTransactionId(int $transactionId): void
    {
        $this->safeCall(
            operation: 'deleteByTransactionId',
            callback: fn () => $this->model->where('transaction_id', $transactionId)->delete(),
            context: ['transaction_id' => $transactionId],
        );
    }

    /** Mark a detail row as straight-cut so it bypasses material order creation. */
    public function markStraightCut(int $detailId): void
    {
        $this->updateById($detailId, ['straight_cut' => 1]);
    }

}
