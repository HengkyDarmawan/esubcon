<?php

declare(strict_types=1);

namespace App\Exceptions;

final class BusinessRuleException extends DomainException
{
    public static function dataInUse(string $entity, int|string $id, string $usedBy): self
    {
        return new self(
            message: sprintf('%s #%s cannot be deleted because it is in use by %s', $entity, (string) $id, $usedBy),
            context: ['entity' => $entity, 'id' => $id, 'used_by' => $usedBy],
        );
    }

    public static function ruleViolation(string $rule, array $context = []): self
    {
        return new self(message: $rule, context: $context);
    }
}
