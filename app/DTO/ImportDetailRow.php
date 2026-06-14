<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class ImportDetailRow
{
    public function __construct(
        public string $productCode,
        public string $productName,
        public ?int $productId,
        public ?int $fixMainBomId,
        public ?array $product,
        public array $boms,
        public string $description,
        public float $balance,
        public float $qty,
        public float $total,
        public string $detail,
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            productCode: (string) ($row['product_code'] ?? ''),
            productName: (string) ($row['product_name'] ?? ''),
            productId: isset($row['product_id']) && $row['product_id'] !== '' ? (int) $row['product_id'] : null,
            fixMainBomId: isset($row['fix_main_bom_id']) && $row['fix_main_bom_id'] !== '' ? (int) $row['fix_main_bom_id'] : null,
            product: $row['product'] ?? null,
            boms: (array) ($row['boms'] ?? []),
            description: (string) ($row['description'] ?? ''),
            balance: (float) ($row['balance'] ?? 0),
            qty: (float) ($row['qty'] ?? 0),
            total: (float) ($row['total'] ?? 0),
            detail: (string) ($row['detail'] ?? ''),
        );
    }

    public function isProductMissing(): bool
    {
        return $this->product === null;
    }

    public function toArray(): array
    {
        return [
            'product_code'    => $this->productCode,
            'product_name'    => $this->productName,
            'product_id'      => $this->productId,
            'fix_main_bom_id' => $this->fixMainBomId,
            'product'         => $this->product,
            'boms'            => $this->boms,
            'description'     => $this->description,
            'balance'         => $this->balance,
            'qty'             => $this->qty,
            'total'           => $this->total,
            'detail'          => $this->detail,
        ];
    }
}
