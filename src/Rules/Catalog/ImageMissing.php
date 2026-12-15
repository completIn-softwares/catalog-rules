<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Product without a main image. Checked on the product only: a variant
 * without its own image shows the product's.
 */
final class ImageMissing extends CatalogRule
{
    public const CODE = 'image_missing';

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
    protected function checkProduct(Product $product): ?Finding
    {
        return $product->hasImage ? null : $this->finding($product);
    }
}
