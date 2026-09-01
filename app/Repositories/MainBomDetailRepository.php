<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MainBomDetailModel;
use Psr\Log\LoggerInterface;

final class MainBomDetailRepository extends BaseRepository
{
    public function __construct(MainBomDetailModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MainBomDetail';
    }

    /** Fetch BOM components joined with their material info, scoped to a subcon. */
    public function findComponentsForBomAndSubcon(int $mainBomId, int $subconId): array
    {
        // Note: main_bom_details.quantity = BOM ratio (material per FG unit), aliased to material_quantity
        //       main_product_details.quantity = subcon stock for this material, aliased to material_quantity_real
        $select = '
            main_bom_details.*,
            main_bom_details.quantity as material_quantity,
            main_products.name as material_name,
            main_products.code as material_code,
            main_products.id as material_id,
            main_product_details.id as main_product_detail_id,
            units.name as unit_name,
            units.id as unit_id,
            main_product_details.quantity as material_quantity_real,
            uc1.unit_id as uc_unit_id,
            uc1.unit_id2 as uc_unit_id2,
            uc2.ratio as uc_ratio,
            uc2.ratio2 as uc_ratio2
        ';

        return $this->safeCall(
            operation: 'findComponentsForBomAndSubcon',
            callback: fn (): array => $this->model
                ->select($select)
                ->join('main_products', 'main_products.id = main_bom_details.main_product_id', 'left')
                ->join(
                    'main_product_details',
                    'main_product_details.main_product_id = main_bom_details.main_product_id and main_product_details.subcon_id = ' . $subconId,
                    'left',
                )
                ->join('units', 'units.id = main_products.unit_id', 'left')
                ->join('unit_conversions uc1', 'uc1.unit_id = main_bom_details.unit_id and uc1.unit_id2 = main_products.unit_id', 'left')
                ->join('unit_conversions uc2', 'uc2.unit_id2 = main_bom_details.unit_id and uc2.unit_id = main_products.unit_id', 'left')
                ->where('main_bom_id', $mainBomId)
                ->orderBy('main_products.name', 'ASC')
                ->findAll(),
            context: ['main_bom_id' => $mainBomId, 'subcon_id' => $subconId],
        );
    }
}
