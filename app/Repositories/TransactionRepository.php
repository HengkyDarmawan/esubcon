<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\CancelFlag;
use App\Enums\TransactionFlag;
use App\Enums\TransactionStatus;
use App\Models\Transactions;
use CodeIgniter\Pager\Pager;
use Psr\Log\LoggerInterface;

final class TransactionRepository extends BaseRepository
{
    private const ENTITY = 'Transaction';

    public function __construct(Transactions $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return self::ENTITY;
    }

    /** CI4-native soft delete — sets deleted_at (overrides BaseRepository's status-based version). */
    public function softDelete(int|string $id): void
    {
        $this->model->delete((int) $id);
    }

    /** Restore a soft-deleted transaction (clears deleted_at). */
    public function restore(int|string $id): void
    {
        $this->model->protect(false)->update((int) $id, ['deleted_at' => null]);
    }

    /** Paginated list with optional search, date range, subcon scope, and material flag. */
    public function paginate(
        int $perPage,
        ?string $search,
        string $dateFrom,
        string $dateTo,
        ?int $subconId,
        ?TransactionFlag $flag = null,
        bool $withDeleted = false,
    ): array {
        $builder = $withDeleted ? $this->model->withDeleted() : $this->model;

        if ($flag !== null) {
            $builder = $builder->where('transaction_material', $flag->value);
        }

        $builder = $builder
            ->where('created_at >=', $dateFrom)
            ->where('created_at <=', $dateTo);

        if ($search !== null && $search !== '') {
            $builder = $builder
                ->groupStart()
                    ->like('code', $search)
                    ->orLike('date', $search)
                    ->orLike('name_sj', $search)
                ->groupEnd();
        }

        if ($subconId !== null) {
            $builder = $builder->where('subcon_id', $subconId);
        }

        $rows = $builder->orderBy('created_at', 'DESC')->paginate($perPage);

        return [
            'rows'  => $rows,
            'pager' => $this->model->pager,
        ];
    }

    /** Paginated list filtered by final status (for reports view). */
    public function paginateFinished(int $perPage, ?string $search, ?int $subconId): array
    {
        $builder = $this->model->where('status_sj', TransactionStatus::FINISHED->value);

        if ($search !== null && $search !== '') {
            $builder = $builder
                ->groupStart()
                    ->like('code', $search)
                    ->orLike('date', $search)
                    ->orLike('vendor', $search)
                ->groupEnd();
        }

        if ($subconId !== null) {
            $builder = $builder->where('subcon_id', $subconId);
        }

        $rows = $builder->orderBy('created_at', 'DESC')->paginate($perPage);

        return [
            'rows'  => $rows,
            'pager' => $this->model->pager,
        ];
    }

    /** Fetch a transaction with its joined details and BOMs (proxies model's custom method). */
    public function findWithDetailsOrFail(int $id): array
    {
        $row = $this->safeCall(
            operation: 'findWithDetails',
            callback: fn () => $this->model->getWithDetails($id),
            context: ['id' => $id],
        );

        if (empty($row)) {
            throw \App\Exceptions\NotFoundException::forEntity(self::ENTITY, $id);
        }

        return $row;
    }

    /** Aggregated PO statistics for the dashboard cards. */
    public function statistics(string $dateFrom, string $dateTo): array
    {
        return $this->safeCall(
            operation: 'statistics',
            callback: fn (): array => $this->model->getPOStats($dateFrom, $dateTo),
            context: ['date_from' => $dateFrom, 'date_to' => $dateTo],
        );
    }

    /** Mark the transaction as cancelled. */
    public function cancel(int $id): void
    {
        $this->updateById($id, ['status_cancel' => CancelFlag::CANCELLED->value]);
    }

    /** Set the production status to active. */
    public function markProductionStarted(int $id): void
    {
        $this->updateById($id, ['status_production' => 1]);
    }

    /** Flag this transaction as the material variant. */
    public function flagAsMaterial(int $id): void
    {
        $this->updateById($id, ['transaction_material' => TransactionFlag::MATERIAL->value]);
    }

    /** All non-deleted transactions matching the given flag — used for dropdowns (no pagination). */
    public function findAllByFlag(TransactionFlag $flag, ?int $subconId = null): array
    {
        $builder = $this->model->where('transaction_material', $flag->value);

        if ($subconId !== null) {
            $builder = $builder->where('subcon_id', $subconId);
        }

        return $builder->orderBy('created_at', 'DESC')->findAll();
    }

    /** Check whether a non-deleted transaction with the given code already exists. */
    public function existsByCode(string $code): bool
    {
        return $this->model->where('code', $code)->countAllResults() > 0;
    }
}
