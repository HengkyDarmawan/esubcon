<?php

declare(strict_types=1);

namespace App\Validation;

final class TransactionRules
{
    public const MAX_PER_PAGE = 100;
    public const DEFAULT_PER_PAGE = 20;

    /** Rule set for the `update` endpoint (legacy PO fields). */
    public static function update(): array
    {
        return [
            'po_date'           => 'permit_empty|valid_date',
            'delivery_date'     => 'permit_empty|valid_date',
            'delivery_address'  => 'permit_empty|max_length[500]',
            'payment_terms'     => 'permit_empty|max_length[100]',
            'buyer_name'        => 'permit_empty|max_length[150]',
            'buyer_detail'      => 'permit_empty|max_length[500]',
            'notes'             => 'permit_empty|max_length[1000]',
        ];
    }

    /** Rule set for the `material_finished` endpoint. */
    public static function materialFinished(): array
    {
        return [
            'finished_irc_at' => 'permit_empty|valid_date',
            'nullable'        => 'permit_empty|in_list[0,1]',
        ];
    }

    /** Sanitize the user-supplied per_page query string. */
    public static function clampPerPage(int|string|null $raw): int
    {
        $value = (int) ($raw ?? self::DEFAULT_PER_PAGE);
        if ($value <= 0) {
            return self::DEFAULT_PER_PAGE;
        }
        return min($value, self::MAX_PER_PAGE);
    }
}
