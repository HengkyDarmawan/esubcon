<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ProductModel;
use Psr\Log\LoggerInterface;

final class ProductRepository extends BaseRepository
{
    public function __construct(ProductModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'Product';
    }

    /** Find a subcon-owned product by code (used by material import). */
    public function findByCodeWithUnit(string $code): ?array
    {
        return $this->safeCall(
            operation: 'findByCodeWithUnit',
            callback: fn () => $this->model
                ->select('products.*, units.name as unit_name')
                ->join('units', 'units.id = products.unit_id', 'left')
                ->join('subcons', 'subcons.id = products.subcon_id', 'left')
                ->where('products.code', $code)
                ->where('subcons.main', 0)
                ->first(),
            context: ['code' => $code],
        );
    }

    /** Find a product by code scoped to a specific subcon. */
    public function findByCodeAndSubcon(string $code, int $subconId): ?array
    {
        return $this->safeCall(
            operation: 'findByCodeAndSubcon',
            callback: fn () => $this->model
                ->where('code', $code)
                ->where('subcon_id', $subconId)
                ->first(),
            context: ['code' => $code, 'subcon_id' => $subconId],
        );
    }

}
