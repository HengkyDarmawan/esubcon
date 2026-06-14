<?php

declare(strict_types=1);

namespace App\Exceptions;

final class NotFoundException extends DomainException
{
    public static function forEntity(string $entity, int|string $id): self
    {
        return new self(
            message: sprintf('%s with identifier "%s" not found', $entity, (string) $id),
            context: ['entity' => $entity, 'id' => $id],
        );
    }
}
