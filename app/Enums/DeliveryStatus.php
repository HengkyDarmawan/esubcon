<?php

declare(strict_types=1);

namespace App\Enums;

enum DeliveryStatus: string
{
    case DRAFT   = 'draft';
    case CONFIRM = 'confirm';
    case CANCEL  = 'cancel';
}
