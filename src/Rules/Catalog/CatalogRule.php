<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Rules\BaseRule;
use CompletIn\CatalogRules\Rules\Category;

/**
 * Rules about the product data itself (SKU, price, image, category, stock,
 * texts).
 */
abstract class CatalogRule extends BaseRule
{
    /**
     * {@inheritDoc}
     */
    public function category(): string
    {
        return Category::CATALOG;
    }
}
