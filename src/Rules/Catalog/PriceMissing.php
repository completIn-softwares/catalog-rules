<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Variant without a price, or priced zero: a variant without a price makes
 * its product impossible to buy. Checked on variants only (they carry the
 * prices).
 */
final class PriceMissing extends CatalogRule
{
    public const CODE = 'price_missing';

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
        return (self::number($variant->price) ?? 0.0) > 0 ? null : $this->finding($product, $variant);
    }
}
