<?php

declare(strict_types=1);

namespace App\Enums;

enum ResultStatus: string
{
    case SUCCESS            = 'success';
    case FAILURE            = 'failure';
    case VALIDATION_FAILURE = 'validation_failure';

    public function flashKey(): string
    {
        return match ($this) {
            self::SUCCESS            => 'success',
            self::FAILURE            => 'error',
            self::VALIDATION_FAILURE => 'errors',
        };
    }
}
