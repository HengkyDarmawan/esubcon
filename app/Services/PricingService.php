<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Satu-satunya tempat nilai komersial dihitung
 * (AUDIT_AND_REFACTOR.md §12, §14, §82 — temuan audit C-01).
 *
 * Sebelum kelas ini ada, subtotal dihitung dengan mengalikan kuantitas
 * transaksi langsung dengan harga, di dua tempat:
 *
 *     // MaterialOrderDetailModel::calculateTotal()
 *     $data['data']['total_price'] = $data['data']['quantity_ordered']
 *                                  * $data['data']['unit_price'];
 *
 *     // TransactionMaterial::addOthersMaterial()
 *     'total_price' => $qty * $unitPrice,
 *
 * `quantity_ordered` berada dalam satuan TRANSAKSI (`unit1`), sedangkan harga
 * berada dalam satuan HARGA — yang sampai sekarang tidak pernah disimpan di
 * mana pun. Untuk pesanan 500 GRAM dengan harga Rp20.000/KG, hasilnya
 * Rp10.000.000 alih-alih Rp10.000 (§130): meleset seribu kali, pada angka yang
 * dipakai untuk settlement (§27).
 *
 * Rumus yang benar menurut §12:
 *
 *     pricing_qty = convert(transaction_qty, transaction_unit -> pricing_unit)
 *     subtotal    = pricing_qty x unit_price
 *
 * Tiga aturan yang dipegang:
 *
 * 1. Konversi SELALU lewat UnitConversionService — tidak ada rumus konversi
 *    yang ditulis ulang di sini (§7).
 * 2. Aritmetika memakai BCMath, tidak pernah float (§13).
 * 3. Harga yang tidak dapat ditentukan melempar exception. Pricelist tanpa
 *    satuan harga TIDAK diasumsikan "sama dengan satuan transaksi" — asumsi
 *    diam-diam seperti itulah akar C-01 (§149).
 */
final class PricingService
{
    /** Skala internal untuk kuantitas. */
    public const QTY_SCALE = 6;

    /** Skala untuk nilai uang. */
    public const MONEY_SCALE = 2;

    /** Persentase waste pada komposisi biaya material. */
    public const WASTE_MULTIPLIER = '1.05';

    private readonly BaseConnection $db;

    public function __construct(
        private readonly UnitConversionService $units,
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Hitung nilai satu baris transaksi, lengkap dengan snapshot untuk §14.
     *
     * Harga dan satuan harga diserahkan pemanggil, karena sumbernya berbeda-beda
     * (pricelist item, pricelist compound, atau masukan manual untuk Others
     * Material). Yang dijamin kelas ini adalah RUMUSNYA, bukan asal harganya.
     *
     * @param string|int|float $qty       kuantitas dalam satuan transaksi
     * @param string|int|float $unitPrice harga per satuan harga
     *
     * @return array{
     *     pricing_qty:string, pricing_unit_id:int, unit_price:string, subtotal:string,
     *     base_qty:string, base_unit_id:int, conversion_factor_snapshot:string,
     *     transaction_unit_id:int, priced_on:string
     * }
     *
     * @throws BusinessRuleException
     */
    public function quote(
        string $itemType,
        int $itemId,
        string|int|float $qty,
        int $transactionUnitId,
        string|int|float $unitPrice,
        ?int $pricingUnitId,
        ?string $onDate = null,
    ): array {
        $onDate ??= date('Y-m-d');

        if ($pricingUnitId === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Harga ini belum memiliki satuan, sehingga nilainya tidak dapat dihitung dengan benar. '
                    . 'Tetapkan satuan harga pada pricelist terlebih dahulu.',
                context: ['item_type' => $itemType, 'item_id' => $itemId],
            );
        }

        // Inti perbaikan C-01: kuantitas dikonversi ke satuan harga LEBIH DULU.
        $pricingQty = $this->units->convertForItem(
            $qty,
            $transactionUnitId,
            $pricingUnitId,
            $itemType,
            $itemId,
            $onDate,
        );

        $conversion = $this->units->getFactorSnapshotForItem(
            $transactionUnitId,
            $pricingUnitId,
            $itemType,
            $itemId,
            $onDate,
        );

        // Kuantitas dalam satuan dasar — nilai yang kelak dipakai ledger (§10).
        $baseUnitId = $this->units->baseUnitIdFor($itemType, $itemId);
        $baseQty    = $this->units->convertForItem($qty, $transactionUnitId, $baseUnitId, $itemType, $itemId, $onDate);

        $price    = $this->money($unitPrice);
        $subtotal = $this->money(bcmul($pricingQty, $price, self::QTY_SCALE));

        return [
            'pricing_qty'                => $pricingQty,
            'pricing_unit_id'            => $pricingUnitId,
            'unit_price'                 => $price,
            'subtotal'                   => $subtotal,
            'base_qty'                   => $baseQty,
            'base_unit_id'               => $baseUnitId,
            'conversion_factor_snapshot' => $conversion['factor'],
            'transaction_unit_id'        => $transactionUnitId,
            'priced_on'                  => $onDate,
        ];
    }

    /**
     * Hitung ulang subtotal dari snapshot yang tersimpan.
     *
     * Inilah cara dokumen historis dan perhitungan settlement dilakukan (§82):
     * master harga maupun master konversi TIDAK disentuh, sehingga nilainya
     * tidak dapat berubah karena perubahan data induk (§14, §67).
     *
     * @throws BusinessRuleException
     */
    public function subtotalFromSnapshot(array $snapshot): string
    {
        foreach (['pricing_qty', 'unit_price_snapshot'] as $key) {
            if (! isset($snapshot[$key]) || $snapshot[$key] === '') {
                throw BusinessRuleException::ruleViolation(
                    rule: "Snapshot harga tidak lengkap: `{$key}` tidak ada.",
                    context: ['snapshot' => array_keys($snapshot)],
                );
            }
        }

        return $this->money(bcmul(
            $this->qty($snapshot['pricing_qty']),
            $this->money($snapshot['unit_price_snapshot']),
            self::QTY_SCALE,
        ));
    }

    /**
     * Susun kolom `material_order_details` dari hasil `quote()`.
     *
     * Kolom lama (`unit_price`, `total_price`) tetap diisi selama masa transisi
     * supaya layar dan PDF yang ada tidak rusak (§146) — nilainya kini benar.
     *
     * @return array<string, mixed>
     */
    public function toDetailColumns(array $quote): array
    {
        return [
            'transaction_unit_id'        => $quote['transaction_unit_id'],
            'base_qty'                   => $quote['base_qty'],
            'base_unit_id'               => $quote['base_unit_id'],
            'conversion_factor_snapshot' => $quote['conversion_factor_snapshot'],
            'pricing_qty'                => $quote['pricing_qty'],
            'pricing_unit_id'            => $quote['pricing_unit_id'],
            'unit_price_snapshot'        => $quote['unit_price'],
            'priced_on'                  => $quote['priced_on'],

            // Kolom lama.
            'unit_price'                 => $quote['unit_price'],
            'total_price'                => $quote['subtotal'],
        ];
    }

    // ------------------------------------------------------ komposisi harga

    /**
     * Biaya material per pcs, termasuk waste 5%.
     *
     * Menggantikan rumus yang selama ini hidup sebagai
     *
     *     (price * berat_bahan) / 1000 * 1.05
     *
     * Pembagian 1000 di sana adalah konversi GRAM -> KG yang di-hardcode: ia
     * mengasumsikan berat selalu dalam gram DAN harga selalu per kilogram
     * (§137). Begitu salah satunya tidak benar, biaya material meleset seribu
     * kali. Di sini konversinya nyata.
     *
     * @throws BusinessRuleException
     */
    public function composeMaterialCostPerPcs(
        string|int|float $unitPrice,
        string|int|float $weightPerPcs,
        int $weightUnitId,
        int $pricingUnitId,
        ?string $itemType = null,
        ?int $itemId = null,
        ?string $onDate = null,
    ): string {
        $weightInPricingUnit = $this->units->convertForItem(
            $weightPerPcs,
            $weightUnitId,
            $pricingUnitId,
            $itemType,
            $itemId,
            $onDate,
        );

        $cost = bcmul($this->money($unitPrice), $weightInPricingUnit, self::QTY_SCALE);

        return $this->money(bcmul($cost, self::WASTE_MULTIPLIER, self::QTY_SCALE));
    }

    /**
     * Total harga per pcs = biaya material + seluruh komponen biaya lain.
     *
     * @param array<int, string|int|float|null> $components
     */
    public function composeTotalPricePerPcs(string|int|float $materialCostPerPcs, array $components): string
    {
        $total = $this->money($materialCostPerPcs);

        foreach ($components as $component) {
            $total = bcadd($total, $this->money($component ?? 0), self::MONEY_SCALE);
        }

        return $this->money($total);
    }

    // ---------------------------------------------------------------- privat

    private function qty(string|int|float $value): string
    {
        return $this->normalize($value, self::QTY_SCALE);
    }

    private function money(string|int|float $value): string
    {
        return $this->normalize($value, self::MONEY_SCALE);
    }

    private function normalize(string|int|float $value, int $scale): string
    {
        if (is_float($value)) {
            $value = number_format($value, self::QTY_SCALE, '.', '');
        }

        $value = trim((string) $value);

        if ($value === '') {
            $value = '0';
        }

        return bcadd($value, '0', $scale);
    }
}
