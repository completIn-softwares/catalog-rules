<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules;

/**
 * Converts values typed in the store units to kg and cm, the units the
 * logistics ranges are written in. Unknown units convert as typed.
 */
final class Units
{
    public const WEIGHT_TO_KG = [
        'kg' => 1.0,
        'g' => 0.001,
        'lbs' => 0.45359237,
        'oz' => 0.028349523125,
    ];

    public const LENGTH_TO_CM = [
        'm' => 100.0,
        'cm' => 1.0,
        'mm' => 0.1,
        'in' => 2.54,
        'yd' => 91.44,
    ];

    /**
     * @param string $weightUnit    Store weight unit (a WEIGHT_TO_KG key).
     * @param string $dimensionUnit Store dimension unit (a LENGTH_TO_CM key).
     */
    public function __construct(
        public readonly string $weightUnit = 'kg',
        public readonly string $dimensionUnit = 'cm',
    ) {
    }

    /**
     * Weight in kg, from the store unit.
     */
    public function toKg(float $weight): float
    {
        return $weight * (self::WEIGHT_TO_KG[$this->weightUnit] ?? 1.0);
    }

    /**
     * Length in cm, from the store unit.
     */
    public function toCm(float $length): float
    {
        return $length * (self::LENGTH_TO_CM[$this->dimensionUnit] ?? 1.0);
    }

    /**
     * Weight in the store unit, from kg.
     */
    public function fromKg(float $kg): float
    {
        return $kg / (self::WEIGHT_TO_KG[$this->weightUnit] ?? 1.0);
    }

    /**
     * Length in the store unit, from cm.
     */
    public function fromCm(float $cm): float
    {
        return $cm / (self::LENGTH_TO_CM[$this->dimensionUnit] ?? 1.0);
    }
}
