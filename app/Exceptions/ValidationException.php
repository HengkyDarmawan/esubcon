<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ValidationException extends DomainException
{
    public function __construct(
        public readonly array $errors,
        string $message = 'Validation failed',
        array $context = [],
    ) {
        parent::__construct($message, $context + ['errors' => $errors]);
    }

    public static function fromFieldErrors(array $errors): self
    {
        return new self(errors: $errors);
    }
}
