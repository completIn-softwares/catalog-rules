<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Stock;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Managed stock with a negative quantity, wherever it is managed: on a
 * variant, or at the product level (a variant whose stock the product
 * manages is left to the product). Standard products only. The detail is
 * the quantity.
 */
final class StockNegative extends CatalogRule
{
    public const CODE = 'stock_negative';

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
        return $this->report($product, null, $product->stock);
    }

    /**
     * {@inheritDoc}
     */
    protected function checkVariant(Product $product, Variant $variant): ?Finding
    {
        return $this->report($product, $variant, $variant->stock);
    }

    private function report(Product $product, ?Variant $variant, ?Stock $stock): ?Finding
    {
        if (null === $stock || !self::isStandard($product) || $stock->quantity >= 0) {
            return null;
        }

        return $this->finding($product, $variant, (string) $stock->quantity);
    }
}
