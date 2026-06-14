<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BomModel;
use Psr\Log\LoggerInterface;

final class BomRepository extends BaseRepository
{
    public function __construct(BomModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'Bom';
    }

    /** Fetch BOM components for a subcon-product joined with their material info. */
    public function findComponentsForProduct(int $productId): array
    {
        // Note: boms.quantity = BOM ratio (material per product unit), aliased to material_quantity
        //       materials.quantity = stock for that material, aliased to material_quantity_real
        $select = '
            boms.*,
            boms.quantity as material_quantity,
            materials.name as material_name,
            materials.code as material_code,
            materials.id as material_id,
            units.name as unit_name,
            materials.quantity as material_quantity_real
        ';

        return $this->safeCall(
            operation: 'findComponentsForProduct',
            callback: fn (): array => $this->model
                ->select($select)
                ->join('materials', 'materials.id = boms.material_id')
                ->join('units', 'units.id = materials.unit_id', 'left')
                ->where('boms.product_id', $productId)
                ->orderBy('materials.name', 'ASC')
                ->findAll(),
            context: ['product_id' => $productId],
        );
    }
}
