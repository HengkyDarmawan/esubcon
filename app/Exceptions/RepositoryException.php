<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class RepositoryException extends DomainException
{
    public static function fromThrowable(Throwable $previous, string $operation, array $context = []): self
    {
        return new self(
            message: sprintf('Repository operation "%s" failed: %s', $operation, $previous->getMessage()),
            context: ['operation' => $operation] + $context,
            previous: $previous,
        );
    }

    public static function operationFailed(string $operation, string $reason, array $context = []): self
    {
        return new self(
            message: sprintf('Repository operation "%s" failed: %s', $operation, $reason),
            context: ['operation' => $operation, 'reason' => $reason] + $context,
        );
    }
}
