<?php

declare(strict_types=1);

namespace App\Enums;

enum ImportMode: string
{
    case MAIN_PRODUCT   = 'main_product';
    case SUBCON_PRODUCT = 'subcon_product';
}
