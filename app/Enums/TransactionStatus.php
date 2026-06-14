<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionStatus: int
{
    case DRAFT             = 0;
    case CONFIRMED_SUBCON  = 1;
    case APPROVED_IRC      = 2;
    case FINISHED          = 3;

    public function label(): string
    {
        return match ($this) {
            self::DRAFT            => 'Draft',
            self::CONFIRMED_SUBCON => 'Confirmed by Subcon',
            self::APPROVED_IRC     => 'Approved by IRC',
            self::FINISHED         => 'Finished',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::DRAFT            => self::CONFIRMED_SUBCON,
            self::CONFIRMED_SUBCON => self::APPROVED_IRC,
            self::APPROVED_IRC     => self::FINISHED,
            self::FINISHED         => null,
        };
    }
}
