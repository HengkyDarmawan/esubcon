<?php

declare(strict_types=1);

namespace App\Enums;

enum CancelFlag: int
{
    case ACTIVE    = 0;
    case CANCELLED = 1;
}
