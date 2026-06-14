<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MainProductDetailModel;
use Psr\Log\LoggerInterface;

final class MainProductDetailRepository extends BaseRepository
{
    public function __construct(MainProductDetailModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MainProductDetail';
    }

    /** Add the received quantity to the running quantity counter. */
    public function adjustQuantity(int $mainProductDetailId, float $newQuantity): void
    {
        $this->updateById($mainProductDetailId, ['quantity' => $newQuantity]);
    }
}
