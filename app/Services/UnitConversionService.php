<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Repositories\UnitConversionRepository;
use App\Repositories\UnitRepository;
use Psr\Log\LoggerInterface;

final class UnitConversionService extends BaseService
{
    public function __construct(
        private readonly UnitRepository $unitRepository,
        private readonly UnitConversionRepository $conversionRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($logger);
    }

    /** Convert a quantity between two units by name, throws when no conversion is registered. */
    public function convertByUnitNames(float $quantity, string $fromUnitName, string $toUnitName): float
    {
        if ($fromUnitName === $toUnitName) {
            return $quantity;
        }

        $fromUnit = $this->unitRepository->findByName($fromUnitName);
        $toUnit   = $this->unitRepository->findByName($toUnitName);

        if ($fromUnit === null || $toUnit === null) {
            return $quantity;
        }

        $forward = $this->conversionRepository->findForward((int) $fromUnit['id'], (int) $toUnit['id']);
        if ($forward !== null) {
            return $quantity * (float) $forward['ratio'] / (float) $forward['ratio2'];
        }

        $reverse = $this->conversionRepository->findReverse((int) $fromUnit['id'], (int) $toUnit['id']);
        if ($reverse !== null) {
            return $quantity * (float) $reverse['ratio2'] / (float) $reverse['ratio'];
        }

        throw BusinessRuleException::ruleViolation(
            rule: 'Unit Conversion not found',
            context: ['from' => $fromUnitName, 'to' => $toUnitName],
        );
    }

    /**
     * Pick the BOM ratio (BOM unit → stock unit) dengan prioritas uc_ratio2 lalu uc_ratio.
     * Jika unit BOM sama dengan unit stok, ratio = 1.0 (tidak perlu konversi).
     * Jika unit berbeda dan tidak ada record konversi → throw exception agar tidak diam-diam salah hitung.
     */
    public function pickBomRatio(array $bomRow, float $default = 1.0): float
    {
        if (isset($bomRow['uc_ratio2']) && $bomRow['uc_ratio2'] !== null && (float) $bomRow['uc_ratio2'] !== 0.0) {
            return (float) $bomRow['uc_ratio2'];
        }
        if (isset($bomRow['uc_ratio']) && $bomRow['uc_ratio'] !== null && (float) $bomRow['uc_ratio'] !== 0.0) {
            return (float) $bomRow['uc_ratio'];
        }

        // Jika unit BOM dan unit stok tersedia, cek apakah memang sama (tidak perlu konversi).
        $bomUnit   = $bomRow['main_bom_details_unit_id'] ?? $bomRow['unit_id'] ?? null;
        $stockUnit = $bomRow['main_products_unit_id']    ?? null;

        if ($bomUnit !== null && $stockUnit !== null && (string) $bomUnit !== (string) $stockUnit) {
            $materialName = $bomRow['material_name'] ?? $bomRow['material_code'] ?? '(unknown)';
            log_message('error', sprintf(
                'pickBomRatio: unit conversion tidak ditemukan untuk material "%s" (BOM unit_id=%s, stock unit_id=%s). Pastikan konversi sudah didaftarkan di Master Unit Conversion.',
                $materialName, $bomUnit, $stockUnit,
            ));
            throw \App\Exceptions\BusinessRuleException::ruleViolation(
                sprintf('Unit conversion tidak ditemukan untuk material "%s". Daftarkan konversi satuan di Master Unit Conversion.', $materialName),
                ['bom_unit_id' => $bomUnit, 'stock_unit_id' => $stockUnit],
            );
        }

        return $default;
    }
}
