<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\NotFoundException;
use App\Repositories\DeliveryProductDetailRepository;
use App\Repositories\DeliveryProductRepository;
use App\Repositories\ProductRepository;
use App\Repositories\SecondProductRepository;
use App\Repositories\SubconRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UnitRepository;
use App\Support\Result;
use Psr\Log\LoggerInterface;

final class DeliveryQueryService extends BaseService
{
    private const FALLBACK_VALUE = '-';

    public function __construct(
        private readonly DeliveryProductRepository $deliveryRepository,
        private readonly DeliveryProductDetailRepository $deliveryDetailRepository,
        private readonly SecondProductRepository $secondProductRepository,
        private readonly ProductRepository $productRepository,
        private readonly UnitRepository $unitRepository,
        private readonly SubconRepository $subconRepository,
        private readonly TransactionRepository $transactionRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($logger);
    }

    /** List confirmed deliveries for a transaction, attaching a total_items count. */
    public function listConfirmedDeliveries(int $transactionId): Result
    {
        return $this->execute('listConfirmedDeliveries', function () use ($transactionId): array {
            $deliveries = $this->deliveryRepository->findConfirmedByTransactionId($transactionId);

            foreach ($deliveries as &$delivery) {
                $delivery['total_items'] = count(
                    $this->deliveryDetailRepository->findByDeliveryId((int) $delivery['id']),
                );
            }

            return $deliveries;
        });
    }

    /** Build the full invoice payload for a confirmed delivery (with subcon + product details). */
    public function buildDeliveryInvoice(int $deliveryId): Result
    {
        return $this->execute('buildDeliveryInvoice', function () use ($deliveryId): array {
            $delivery = $this->deliveryRepository->findByIdOrFail($deliveryId);

            if ($delivery['status'] !== DeliveryStatus::CONFIRM->value) {
                throw BusinessRuleException::ruleViolation(
                    rule: 'Delivery is not confirmed yet',
                    context: ['delivery_id' => $deliveryId, 'status' => $delivery['status']],
                );
            }

            $transaction = $this->transactionRepository->findByIdOrFail((int) $delivery['transaction_id']);
            $subcon      = $this->subconRepository->findByIdOrFail((int) $transaction['subcon_id']);

            $delivery['subcon_name']    = $subcon['name'];
            $delivery['subcon_address'] = $subcon['address'];
            $delivery['subcon_phone']   = $subcon['phone'];

            $details = $this->deliveryDetailRepository->findByDeliveryId($deliveryId);
            foreach ($details as &$detail) {
                $this->decorateDeliveryDetail($detail, (int) $transaction['subcon_id']);
            }

            $delivery['details'] = $details;
            return $delivery;
        });
    }

    private function decorateDeliveryDetail(array &$detail, int $subconId): void
    {
        $product = $this->secondProductRepository->findById((int) $detail['product_id']);

        if ($product === null) {
            $detail['product_code'] = self::FALLBACK_VALUE;
            $detail['product_name'] = self::FALLBACK_VALUE;
            $detail['unit_name']    = self::FALLBACK_VALUE;
        } else {
            $detail['product_code'] = $product['code'];
            $detail['product_name'] = $product['name'];

            try {
                $unit = $this->unitRepository->findByIdOrFail((int) $product['unit_id']);
                $detail['unit_name'] = $unit['name'];
            } catch (NotFoundException) {
                $detail['unit_name'] = self::FALLBACK_VALUE;
            }
        }

        $detail['qty_received'] ??= 0;
    }
}
