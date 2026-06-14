<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\RecordStatus;
use App\Exceptions\DomainException;
use App\Exceptions\NotFoundException;
use App\Exceptions\RepositoryException;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Psr\Log\LoggerInterface;
use Throwable;

abstract class BaseRepository
{
    protected const STATUS_COLUMN = 'status';

    public function __construct(
        protected readonly Model $model,
        protected readonly LoggerInterface $logger,
    ) {}

    /** Human-readable entity name used in error messages. */
    abstract protected function entityName(): string;

    /** Find by primary key or throw NotFoundException. */
    public function findByIdOrFail(int|string $id): array
    {
        $row = $this->safeCall(
            operation: 'findByIdOrFail',
            callback: fn (): mixed => $this->model->find($id),
            context: ['id' => $id],
        );

        if ($row === null) {
            throw NotFoundException::forEntity($this->entityName(), $id);
        }

        return (array) $row;
    }

    /** Find active record by primary key or throw NotFoundException. */
    public function findActiveOrFail(int|string $id): array
    {
        $row = $this->findByIdOrFail($id);

        if ((int) ($row[static::STATUS_COLUMN] ?? 0) !== RecordStatus::ACTIVE->value) {
            throw NotFoundException::forEntity($this->entityName(), $id);
        }

        return $row;
    }

    /** Return all records as array (use sparingly on large tables). */
    public function all(): array
    {
        return $this->safeCall(
            operation: 'all',
            callback: fn (): array => $this->model->findAll(),
        );
    }

    /** Return active records using the status column. */
    public function allActive(): array
    {
        return $this->safeCall(
            operation: 'allActive',
            callback: fn (): array => $this->model
                ->where(static::STATUS_COLUMN, RecordStatus::ACTIVE->dbValue())
                ->findAll(),
        );
    }

    /** Insert and return the new primary key. */
    public function create(array $attributes): int
    {
        $newId = $this->safeCall(
            operation: 'create',
            callback: fn (): int|string|false => $this->model->insert($attributes, true),
            context: ['attributes' => array_keys($attributes)],
        );

        if ($newId === false) {
            throw RepositoryException::operationFailed(
                operation: 'create',
                reason: 'Insert returned false',
                context: ['entity' => $this->entityName(), 'errors' => $this->model->errors()],
            );
        }

        return (int) $newId;
    }

    /** Update an existing record by primary key. */
    public function updateById(int|string $id, array $attributes): void
    {
        $this->findByIdOrFail($id);

        $ok = $this->safeCall(
            operation: 'updateById',
            callback: fn (): bool => $this->model->update($id, $attributes),
            context: ['id' => $id, 'attributes' => array_keys($attributes)],
        );

        if ($ok === false) {
            throw RepositoryException::operationFailed(
                operation: 'updateById',
                reason: 'Update returned false',
                context: ['id' => $id, 'errors' => $this->model->errors()],
            );
        }
    }

    /** Soft delete by setting status column to INACTIVE. */
    public function softDelete(int|string $id): void
    {
        $this->updateById($id, [static::STATUS_COLUMN => RecordStatus::INACTIVE->dbValue()]);
    }

    /** Hard delete from the database. Prefer softDelete for audit safety. */
    public function hardDelete(int|string $id): void
    {
        $this->findByIdOrFail($id);

        $this->safeCall(
            operation: 'hardDelete',
            callback: fn (): bool => $this->model->delete($id, purge: true),
            context: ['id' => $id],
        );
    }

    /** Run an operation inside a transaction. Rolls back on any throwable. */
    public function transaction(callable $operation): mixed
    {
        $db = $this->db();
        $db->transBegin();

        try {
            $result = $operation();
        } catch (Throwable $e) {
            $db->transRollback();
            $this->logger->error('[Repository] transaction rolled back', [
                'entity' => $this->entityName(),
                'error'  => $e->getMessage(),
            ]);
            if ($e instanceof DomainException) {
                throw $e;
            }
            throw RepositoryException::fromThrowable($e, 'transaction');
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            throw RepositoryException::operationFailed(
                operation: 'transaction',
                reason: 'Transaction status returned false',
                context: ['entity' => $this->entityName()],
            );
        }

        $db->transCommit();
        return $result;
    }

    /** Expose the underlying Query Builder for repository-specific queries. */
    protected function builder(?string $table = null): BaseBuilder
    {
        return $table === null ? $this->model->builder() : $this->db()->table($table);
    }

    /** Underlying database connection. */
    protected function db(): BaseConnection
    {
        return $this->model->db;
    }

    /** Wrap a callback with try/catch + logger; rethrows as RepositoryException. */
    protected function safeCall(string $operation, callable $callback, array $context = []): mixed
    {
        try {
            return $callback();
        } catch (DomainException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->logger->error('[Repository] ' . $operation . ' failed', [
                'entity'  => $this->entityName(),
                'error'   => $e->getMessage(),
                'context' => $context,
            ]);
            throw RepositoryException::fromThrowable($e, $operation, $context);
        }
    }
}
