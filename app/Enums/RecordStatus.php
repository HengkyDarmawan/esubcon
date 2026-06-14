<?php

declare(strict_types=1);

namespace App\Enums;

enum RecordStatus: int
{
    case INACTIVE = 0;
    case ACTIVE   = 1;

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE   => 'Active',
            self::INACTIVE => 'Inactive',
        };
    }

    public static function fromMixed(mixed $value): self
    {
        if ($value instanceof self) {
            return $value;
        }
        return self::from((int) $value);
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    /** Stringified value for DB columns stored as varchar (PostgreSQL is strict about types). */
    public function dbValue(): string
    {
        return (string) $this->value;
    }
}
