<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\DeliveryStatus;
use App\Models\DeliveryProductModel;
use Psr\Log\LoggerInterface;

final class DeliveryProductRepository extends BaseRepository
{
    public function __construct(DeliveryProductModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'DeliveryProduct';
    }

    /** Fetch all confirmed deliveries for a transaction, newest first. */
    public function findConfirmedByTransactionId(int $transactionId): array
    {
        return $this->safeCall(
            operation: 'findConfirmedByTransactionId',
            callback: fn (): array => $this->model
                ->where('transaction_id', $transactionId)
                ->where('status', DeliveryStatus::CONFIRM->value)
                ->orderBy('date', 'DESC')
                ->findAll(),
            context: ['transaction_id' => $transactionId],
        );
    }
}
