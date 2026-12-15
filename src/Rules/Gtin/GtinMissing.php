<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Gtin;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Sellable variant without a GTIN. Only a tip: a product without a barcode
 * is legitimate (the NF-e takes "SEM GTIN"), but marketplaces ask for one.
 * Checked on variants only: each needs its own GTIN, and a product-level
 * GTIN (variable parent, grouped product) is not sold as an item.
 */
final class GtinMissing extends GtinRule
{
    public const CODE = 'gtin_missing';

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
    protected function verdict(): string
    {
        return Gtin::MISSING;
    }

    /**
     * {@inheritDoc}
     */
    protected function checkProduct(Product $product): ?Finding
    {
        return null;
    }
}
