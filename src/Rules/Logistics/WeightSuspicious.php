<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Logistics;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\Severity;
use CompletIn\CatalogRules\Rules\Units;

/**
 * Weight outside a plausible range: catches the classic "typed grams in a
 * kg field" (500 kg). A missing weight is weight_missing's.
 */
final class WeightSuspicious extends LogisticsRule
{
    public const CODE = 'weight_suspicious';

    public const MIN_KG = 0.001;
    public const MAX_KG = 100.0;

    /**
     * @param Units $units Store units.
     * @param float $minKg Lowest plausible weight, in kg.
     * @param float $maxKg Highest plausible weight, in kg.
     */
    public function __construct(Units $units, private float $minKg = self::MIN_KG, private float $maxKg = self::MAX_KG)
    {
        parent::__construct($units);
    }

    /**
     * {@inheritDoc}
     */
    public function code(): string
    {
        return self::CODE;
    }

    /**
     * {@inheritDoc}
     */
    public function severity(): string
    {
        return Severity::WARNING;
    }

    /**
     * {@inheritDoc}
     */
    protected function checkVariant(Product $product, Variant $variant): ?Finding
    {
        $weight = self::number($variant->weight) ?? 0.0;

        if (!$this->applies($product, $variant) || $weight <= 0) {
            return null;
        }

        $kg = $this->units->toKg($weight);

        if ($kg >= $this->minKg && $kg <= $this->maxKg) {
            return null;
        }

        return $this->finding($product, $variant, trim($variant->weight) . ' ' . $this->units->weightUnit);
    }
}
