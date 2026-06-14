<?php

declare(strict_types=1);

namespace App\Enums;

enum MaterialOrderStatus: string
{
    case PENDING   = 'pending';
    case CONFIRMED = 'confirmed';
    case RECEIVED  = 'received';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'Pending',
            self::CONFIRMED => 'Confirmed',
            self::RECEIVED  => 'Received',
            self::CANCELLED => 'Cancelled',
        };
    }
}
