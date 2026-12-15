<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Logistics;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Shipped variant without weight, or with weight zero.
 */
final class WeightMissing extends LogisticsRule
{
    public const CODE = 'weight_missing';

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
        if (!$this->applies($product, $variant) || (self::number($variant->weight) ?? 0.0) > 0) {
            return null;
        }

        return $this->finding($product, $variant);
    }
}
