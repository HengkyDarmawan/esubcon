<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class ImportHeader
{
    public function __construct(
        public string $code,
        public string $vendor,
        public ?string $date = null,
    ) {}

    public static function fromArray(array $payload): self
    {
        return new self(
            code: (string) ($payload['code'] ?? ''),
            vendor: (string) ($payload['vendor'] ?? ''),
            date: $payload['date'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'code'   => $this->code,
            'vendor' => $this->vendor,
            'date'   => $this->date,
        ];
    }
}
