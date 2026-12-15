<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Logistics;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Shipped variant missing any of length, width and height (empty or zero).
 */
final class DimensionsMissing extends LogisticsRule
{
    public const CODE = 'dimensions_missing';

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
        return Severity::ERROR;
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
            if ((self::number($value) ?? 0.0) <= 0) {
                return $this->finding($product, $variant, $this->dimensionsDetail($variant));
            }
        }

        return null;
    }
}
