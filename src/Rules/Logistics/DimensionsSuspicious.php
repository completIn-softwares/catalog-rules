<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Logistics;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\Severity;
use CompletIn\CatalogRules\Rules\Units;

/**
 * A dimension outside a plausible range (typed in the wrong unit). Missing
 * dimensions are dimensions_missing's.
 */
final class DimensionsSuspicious extends LogisticsRule
{
    public const CODE = 'dimensions_suspicious';

    public const MIN_CM = 0.1;
    public const MAX_CM = 300.0;

    /**
     * @param Units $units Store units.
     * @param float $minCm Shortest plausible dimension, in cm.
     * @param float $maxCm Longest plausible dimension, in cm.
     */
    public function __construct(Units $units, private float $minCm = self::MIN_CM, private float $maxCm = self::MAX_CM)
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
        if (!$this->applies($product, $variant)) {
            return null;
        }

        foreach (self::dimensions($variant) as $value) {
            $length = self::number($value) ?? 0.0;

            if ($length <= 0) {
                continue;
            }

            $cm = $this->units->toCm($length);

            if ($cm < $this->minCm || $cm > $this->maxCm) {
                return $this->finding($product, $variant, $this->dimensionsDetail($variant));
            }
        }

        return null;
    }
}
