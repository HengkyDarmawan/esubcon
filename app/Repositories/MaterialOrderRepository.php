<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\MaterialOrderStatus;
use App\Models\MaterialOrderModel;
use Psr\Log\LoggerInterface;

final class MaterialOrderRepository extends BaseRepository
{
    public function __construct(MaterialOrderModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MaterialOrder';
    }

    /** Create a new pending material order tied to a purchase order. */
    public function createPending(int $purchaseOrderId, int $createdBy, string $orderDate): int
    {
        return $this->create([
            'purchase_order_id' => $purchaseOrderId,
            'supplier_name'     => '',
            'supplier_contact'  => '',
            'order_date'        => $orderDate,
            'status'            => MaterialOrderStatus::PENDING->value,
            'created_by'        => $createdBy,
            'notes'             => '',
        ]);
    }

    /** Proxy to the model's hand-rolled join query. */
    public function findOrdersByTransaction(int $purchaseOrderId): array
    {
        return $this->safeCall(
            operation: 'findOrdersByTransaction',
            callback: fn (): array => $this->model->getOrdersByPO($purchaseOrderId),
            context: ['purchase_order_id' => $purchaseOrderId],
        );
    }

    /** Fetch material orders joined with their details and material info for the finishing step. */
    public function findOrdersWithDetailsForFinish(int $purchaseOrderId, string $materialJoin): array
    {
        $select = '
            material_orders.*,
            p.code as material_code,
            mod.quantity_received as mod_quantity_received,
            mod.quantity_needed as mod_quantity_needed,
            mod.material_id as mod_material_id,
            mod.unit1 as mod_unit1,
            mod.unit2 as mod_unit2
        ';

        return $this->safeCall(
            operation: 'findOrdersWithDetailsForFinish',
            callback: function () use ($purchaseOrderId, $materialJoin, $select): array {
                $builder = $this->model
                    ->select($select)
                    ->join('material_order_details mod', 'material_orders.id = mod.material_order_id');

                if ($materialJoin === 'main_product_details') {
                    $builder = $builder
                        ->join('main_product_details pd', 'pd.id = mod.material_id', 'left')
                        ->join('main_products p', 'p.id = pd.main_product_id', 'left');
                } else {
                    $builder = $builder->join('materials p', 'p.id = mod.material_id');
                }

                return $builder
                    ->where('material_orders.purchase_order_id', $purchaseOrderId)
                    ->findAll();
            },
            context: ['purchase_order_id' => $purchaseOrderId, 'material_join' => $materialJoin],
        );
    }
}
