<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MainPricelistDetailModel;
use Psr\Log\LoggerInterface;

final class MainPricelistRepository extends BaseRepository
{
    public function __construct(MainPricelistDetailModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MainPricelist';
    }

    /** Return joined detail+header rows for FG+subcon, ordered by header end_date ASC. */
    public function listForMainProductAndSubcon(int $mainProductId, int $subconId): array
    {
        return (array) $this->safeCall(
            operation: 'listForMainProductAndSubcon',
            callback: fn () => $this->model
                ->select('main_pricelist_details.id AS detail_id,
                          main_pricelist_details.status AS detail_status,
                          main_pricelist_details.total_price,
                          main_pricelists.id AS header_id,
                          main_pricelists.status AS header_status,
                          main_pricelists.start_date,
                          main_pricelists.end_date')
                ->join('main_pricelists', 'main_pricelists.id = main_pricelist_details.main_pricelist_id', 'inner')
                ->where('main_pricelist_details.main_product_id', $mainProductId)
                ->where('main_pricelists.subcon_id', $subconId)
                ->orderBy('main_pricelists.end_date', 'ASC')
                ->findAll(),
            context: ['main_product_id' => $mainProductId, 'subcon_id' => $subconId],
        );
    }
}
