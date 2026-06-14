<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class ExcelImportPayload
{
    /** @param list<ImportDetailRow> $details */
    public function __construct(
        public ImportHeader $header,
        public array $details,
        public ?string $message = null,
    ) {}

    public static function fromArray(array $payload): self
    {
        $details = array_map(
            static fn (array $row): ImportDetailRow => ImportDetailRow::fromArray($row),
            (array) ($payload['details'] ?? []),
        );

        return new self(
            header: ImportHeader::fromArray((array) ($payload['header'] ?? [])),
            details: $details,
            message: $payload['message'] ?? null,
        );
    }

    public function hasDetails(): bool
    {
        return $this->details !== [];
    }

    /** @return list<ImportDetailRow> */
    public function missingProducts(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->isProductMissing(),
        ));
    }

    public function toArray(): array
    {
        return [
            'header'  => $this->header->toArray(),
            'details' => array_map(static fn (ImportDetailRow $r): array => $r->toArray(), $this->details),
            'message' => $this->message,
        ];
    }
}
