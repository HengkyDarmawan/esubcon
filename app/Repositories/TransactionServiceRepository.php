<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\TransactionServiceModel;
use Psr\Log\LoggerInterface;

final class TransactionServiceRepository extends BaseRepository
{
    private const ENTITY = 'TransactionService';

    public function __construct(TransactionServiceModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return self::ENTITY;
    }

    public function softDelete(int|string $id): void
    {
        $this->model->delete((int) $id);
    }

    public function restore(int|string $id): void
    {
        $this->model->protect(false)->update((int) $id, ['deleted_at' => null]);
    }

    public function hardDelete(int|string $id): void
    {
        $this->safeCall(
            operation: 'hardDelete',
            callback: fn () => $this->model->delete((int) $id, true),
            context: ['id' => $id],
        );
    }

    public function existsByCode(string $code): bool
    {
        return $this->model->withDeleted()->where('code', $code)->countAllResults() > 0;
    }

    public function getList(
        string $dateFrom,
        string $dateTo,
        ?int   $subconId,
        bool   $withDeleted = false,
    ): array {
        $builder = $withDeleted ? $this->model->withDeleted() : $this->model;

        $builder = $builder
            ->where('created_at >=', $dateFrom . ' 00:00:00')
            ->where('created_at <=', $dateTo . ' 23:59:59');

        if ($subconId !== null) {
            $builder = $builder->where('subcon_id', $subconId);
        }

        return $builder->orderBy('created_at', 'DESC')->findAll() ?? [];
    }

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
}
