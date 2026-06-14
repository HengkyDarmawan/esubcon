<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MainProductModel;
use Psr\Log\LoggerInterface;

final class MainProductRepository extends BaseRepository
{
    public function __construct(MainProductModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MainProduct';
    }

    /** Find a main product by code, with detail row scoped to a subcon. */
    public function findByCodeWithDetailForSubcon(string $code, int $subconId): ?array
    {
        $select = '
            main_products.*,
            main_product_details.quantity,
            main_product_details.subcon_id,
            main_product_details.id as main_product_detail_id,
            units.name as unit_name
        ';

        return $this->safeCall(
            operation: 'findByCodeWithDetailForSubcon',
            callback: fn () => $this->model
                ->select($select)
                ->join(
                    'main_product_details',
                    'main_product_details.main_product_id = main_products.id and main_product_details.subcon_id = ' . $subconId,
                    'left',
                )
                ->join('units', 'units.id = main_products.unit_id', 'left')
                ->where('main_products.code', $code)
                ->first(),
            context: ['code' => $code, 'subcon_id' => $subconId],
        );
    }
}
