<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\ProductType;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Variant without its own SKU: ERP, NF-e and marketplaces treat each
 * variant as a separate item, so one showing its parent's SKU counts as
 * missing. A product-level SKU (WooCommerce variable parent) is checked
 * too, except on grouped products.
 */
final class SkuMissing extends CatalogRule
{
    public const CODE = 'sku_missing';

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
        if (null === $product->sku || ProductType::Grouped === $product->type || '' !== trim($product->sku)) {
            return null;
        }

        return $this->finding($product);
    }

    /**
     * {@inheritDoc}
     */
    protected function checkVariant(Product $product, Variant $variant): ?Finding
    {
        return '' === trim($variant->sku) ? $this->finding($product, $variant) : null;
    }
}
