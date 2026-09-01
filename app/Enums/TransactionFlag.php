<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionFlag: int
{
    case PRODUCT  = 0;
    case MATERIAL = 1;

    public function label(): string
    {
        return match ($this) {
            self::PRODUCT  => 'Product Transaction',
            self::MATERIAL => 'Material Transaction',
        };
    }
}
