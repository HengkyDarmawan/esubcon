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

    /**
     * Hapus header material_orders milik transaksi yang tidak punya baris detail apa pun.
     * Membersihkan sisa header kosong (mis. dari generate lama yang membuat 1 header per material).
     */
    public function deleteEmptyByTransaction(int $purchaseOrderId): void
    {
        $this->safeCall(
            operation: 'deleteEmptyByTransaction',
            callback: function () use ($purchaseOrderId): bool {
                $usedRows = $this->db()->table('material_order_details')
                    ->select('material_order_id')
                    ->distinct()
                    ->get()->getResultArray();
                $usedIds = array_map(static fn ($r): int => (int) $r['material_order_id'], $usedRows);

                $builder = $this->db()->table('material_orders')
                    ->where('purchase_order_id', $purchaseOrderId);
                if ($usedIds !== []) {
                    $builder->whereNotIn('id', $usedIds);
                }

                return $builder->delete();
            },
            context: ['purchase_order_id' => $purchaseOrderId],
        );
    }

    /** Return the (first) material_orders header id for a transaction, or null when none exists. */
    public function findHeaderIdByTransaction(int $purchaseOrderId): ?int
    {
        return $this->safeCall(
            operation: 'findHeaderIdByTransaction',
            callback: function () use ($purchaseOrderId): ?int {
                $row = $this->model
                    ->where('purchase_order_id', $purchaseOrderId)
                    ->orderBy('id', 'ASC')
                    ->first();

                return $row ? (int) $row['id'] : null;
            },
            context: ['purchase_order_id' => $purchaseOrderId],
        );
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
            mo_det.quantity_received as mod_quantity_received,
            mo_det.quantity_needed as mod_quantity_needed,
            mo_det.material_id as mod_material_id,
            mo_det.unit1 as mod_unit1,
            mo_det.unit2 as mod_unit2,
            mo_det.is_manual as mod_is_manual,
            mo_det.id as mod_id
        ';

        return $this->safeCall(
            operation: 'findOrdersWithDetailsForFinish',
            callback: function () use ($purchaseOrderId, $materialJoin, $select): array {
                $builder = $this->model
                    ->select($select)
                    ->join('material_order_details mo_det', 'material_orders.id = mo_det.material_order_id');

                if ($materialJoin === 'main_product_details') {
                    $builder = $builder
                        ->join('main_product_details pd', 'pd.id = mo_det.material_id', 'left')
                        ->join('main_products p', 'p.id = pd.main_product_id', 'left');
                } else {
                    $builder = $builder->join('materials p', 'p.id = mo_det.material_id');
                }

                return $builder
                    ->where('material_orders.purchase_order_id', $purchaseOrderId)
                    ->findAll();
            },
            context: ['purchase_order_id' => $purchaseOrderId, 'material_join' => $materialJoin],
        );
    }
}
