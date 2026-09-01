<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Exceptions\NotFoundException;
use App\Models\SubconModel;
use Psr\Log\LoggerInterface;

final class SubconRepository extends BaseRepository
{
    public function __construct(SubconModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'Subcon';
    }

    /** Look up a subcon by its short code (e.g. import header vendor). */
    public function findByCode(string $code): ?array
    {
        return $this->safeCall(
            operation: 'findByCode',
            callback: fn () => $this->model->where('code', $code)->first(),
            context: ['code' => $code],
        );
    }

    /** Look up a subcon by its full name. */
    public function findByName(string $name): ?array
    {
        return $this->safeCall(
            operation: 'findByName',
            callback: fn () => $this->model->where('name', $name)->first(),
            context: ['name' => $name],
        );
    }

    /** Look up by code or name, in that order. Throws when neither matches. */
    public function findByCodeOrNameOrFail(string $value): array
    {
        $row = $this->findByCode($value) ?? $this->findByName($value);

        if ($row === null) {
            throw NotFoundException::forEntity('Subcon', $value);
        }

        return $row;
    }
}
