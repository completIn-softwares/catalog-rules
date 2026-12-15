<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Product only in the platform's default category ("Uncategorized"), or in
 * none: the consumer strips the default category, so the list is empty.
 * Checked on the product only: variants share its categories.
 */
final class CategoryDefault extends CatalogRule
{
    public const CODE = 'category_default';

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
        return [] === $product->categoryIds ? $this->finding($product) : null;
    }
}
