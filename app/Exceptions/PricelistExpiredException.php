<?php

declare(strict_types=1);

namespace App\Exceptions;

final class PricelistExpiredException extends DomainException
{
    public static function forProduct(string $code, string $name): self
    {
        return new self(
            message: sprintf('Product %s - %s Pricelist Expired', $code, $name),
            context: ['code' => $code, 'name' => $name],
        );
    }

    public static function forMaterial(string $code, string $name): self
    {
        return new self(
            message: sprintf('Material %s - %s does not have a Pricelist', $code, $name),
            context: ['code' => $code, 'name' => $name],
        );
    }
}
