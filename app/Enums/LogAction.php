<?php

declare(strict_types=1);

namespace App\Enums;

enum LogAction: string
{
    case CREATE      = 'CREATE';
    case UPDATE      = 'UPDATE';
    case DELETE      = 'DELETE';
    case SOFT_DELETE = 'SOFT_DELETE';
    case IMPORT      = 'IMPORT';
    case EXPORT      = 'EXPORT';
    case LOGIN       = 'LOGIN';
    case LOGOUT      = 'LOGOUT';
    case APPROVE     = 'APPROVE';
    case REJECT      = 'REJECT';

    public function describe(): string
    {
        return match ($this) {
            self::CREATE      => 'Created a record',
            self::UPDATE      => 'Updated a record',
            self::DELETE      => 'Permanently deleted a record',
            self::SOFT_DELETE => 'Marked a record as inactive',
            self::IMPORT      => 'Imported records from file',
            self::EXPORT      => 'Exported records to file',
            self::LOGIN       => 'User logged in',
            self::LOGOUT      => 'User logged out',
            self::APPROVE     => 'Approved a record',
            self::REJECT      => 'Rejected a record',
        };
    }
}
