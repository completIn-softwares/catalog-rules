<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Product without a brand. Skipped when the platform has no brand field.
 */
final class BrandMissing extends CatalogRule
{
    public const CODE = 'brand_missing';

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
        return Severity::TIP;
    }

    /**
     * {@inheritDoc}
     */
    protected function checkProduct(Product $product): ?Finding
    {
        return null !== $product->brand && '' === trim($product->brand) ? $this->finding($product) : null;
    }
}
