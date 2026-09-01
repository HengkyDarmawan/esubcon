<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SecondProductModel;
use Psr\Log\LoggerInterface;

final class SecondProductRepository extends BaseRepository
{
    public function __construct(SecondProductModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'SecondProduct';
    }

    /** Find a second product by its primary key (used in delivery invoice). */
    public function findById(int $id): ?array
    {
        return $this->safeCall(
            operation: 'findById',
            callback: fn () => $this->model->find($id),
            context: ['id' => $id],
        );
    }
}
