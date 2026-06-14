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

    /** Pick the BOM ratio according to the original controller's priority (uc_ratio2 first, fall back to uc_ratio). */
    public function pickBomRatio(array $bomRow, float $default = 1.0): float
    {
        if (isset($bomRow['uc_ratio2']) && $bomRow['uc_ratio2'] !== null && (float) $bomRow['uc_ratio2'] !== 0.0) {
            return (float) $bomRow['uc_ratio2'];
        }
        if (isset($bomRow['uc_ratio']) && $bomRow['uc_ratio'] !== null && (float) $bomRow['uc_ratio'] !== 0.0) {
            return (float) $bomRow['uc_ratio'];
        }
        return $default;
    }
}
