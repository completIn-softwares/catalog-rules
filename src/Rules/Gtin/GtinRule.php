<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Gtin;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\BaseRule;
use CompletIn\CatalogRules\Rules\Category;

/**
 * A GTIN rule reports one Gtin verdict. A filled GTIN is validated wherever
 * it is: on each variant and at the product level (a WooCommerce variable
 * parent or grouped product). A null GTIN means the platform has no GTIN
 * field there, and the rule skips it. The detail is the stored value.
 */
abstract class GtinRule extends BaseRule
{
    /**
     * The Gtin verdict this rule reports.
     */
    abstract protected function verdict(): string;

    /**
     * {@inheritDoc}
     */
    public function category(): string
    {
        return Category::GTIN;
    }

    /**
     * {@inheritDoc}
     */
    protected function checkProduct(Product $product): ?Finding
    {
        return $this->report($product, null, $product->gtin);
    }

    /**
     * {@inheritDoc}
     */
    protected function checkVariant(Product $product, Variant $variant): ?Finding
    {
        return $this->report($product, $variant, $variant->gtin);
    }

    /**
     * Finding when a GTIN gets this rule's verdict.
     */
    protected function report(Product $product, ?Variant $variant, ?string $gtin): ?Finding
    {
        if (null === $gtin || Gtin::classify($gtin) !== $this->verdict()) {
            return null;
        }

        return $this->finding($product, $variant, Gtin::MISSING === $this->verdict() ? null : trim($gtin));
    }
}
