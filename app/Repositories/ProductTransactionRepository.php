<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ProductTransactionModel;
use Psr\Log\LoggerInterface;

final class ProductTransactionRepository extends BaseRepository
{
    public function __construct(ProductTransactionModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'ProductTransaction';
    }

    /** Record a product line for a transaction snapshot. */
    public function record(int $transactionId, int $productId, float $quantity, float $price): int
    {
        return $this->create([
            'transaction_id' => $transactionId,
            'product_id'     => $productId,
            'quantity'       => $quantity,
            'price'          => $price,
        ]);
    }
}
