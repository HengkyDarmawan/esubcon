<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MaterialTransactionModel;
use Psr\Log\LoggerInterface;

final class MaterialTransactionRepository extends BaseRepository
{
    public function __construct(MaterialTransactionModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MaterialTransaction';
    }

    /** Record a material line allocated to a transaction. */
    public function record(int $transactionId, int $materialId, float $quantity, float $bomQuantity, float $price): int
    {
        return $this->create([
            'transaction_id' => $transactionId,
            'material_id'    => $materialId,
            'quantity'       => $quantity,
            'bom_quantity'   => $bomQuantity,
            'price'          => $price,
        ]);
    }

    /** Update the price for a previously recorded material line. */
    public function updatePrice(int $transactionId, int $materialId, float $price): void
    {
        $this->safeCall(
            operation: 'updatePrice',
            callback: fn () => $this->model
                ->where([
                    'transaction_id' => $transactionId,
                    'material_id'    => $materialId,
                ])
                ->set(['price' => $price])
                ->update(),
            context: ['transaction_id' => $transactionId, 'material_id' => $materialId],
        );
    }
}
