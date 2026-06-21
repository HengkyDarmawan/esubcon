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

    /** @return list<ImportDetailRow> */
    public function missingMainBoms(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->isMainBomMissing(),
        ));
    }

    /** @return list<ImportDetailRow> */
    public function inactiveMainBoms(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->isMainBomInactive(),
        ));
    }

    /** @return list<ImportDetailRow> */
    public function expiredMainBoms(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->isMainBomExpired(),
        ));
    }

    /** @return list<ImportDetailRow> */
    public function missingMainPricelists(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->isMainPricelistMissing(),
        ));
    }

    /** @return list<ImportDetailRow> */
    public function inactiveMainPricelists(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->isMainPricelistInactive(),
        ));
    }

    /** @return list<ImportDetailRow> */
    public function expiredMainPricelists(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->isMainPricelistExpired(),
        ));
    }

    /** @return list<ImportDetailRow> rows where qty is zero or negative */
    public function zeroQtyRows(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->qty <= 0,
        ));
    }

    /** @return list<string> product codes that appear more than once */
    public function duplicateProductCodes(): array
    {
        $codes = array_map(static fn (ImportDetailRow $row): string => $row->productCode, $this->details);
        $dupes = array_diff_assoc($codes, array_unique($codes));
        return array_values(array_unique($dupes));
    }

    /** @return list<ImportDetailRow> rows where product found, BOM is active, but component list is empty */
    public function emptyBomRows(): array
    {
        return array_values(array_filter(
            $this->details,
            static fn (ImportDetailRow $row): bool => $row->product !== null && $row->boms === [] && $row->mainBomStatus === 'active',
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
