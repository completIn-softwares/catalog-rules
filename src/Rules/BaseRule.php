<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\ProductType;
use CompletIn\CatalogRules\Product\Variant;

/**
 * Checks the product itself, then each of its variants. A rule overrides
 * the level(s) it reads; findings carry the product name as label and a
 * language-neutral detail.
 */
abstract class BaseRule implements Rule
{
    /**
     * {@inheritDoc}
     */
    public function check(Product $product): array
    {
        $findings = [];
        $finding = $this->checkProduct($product);

        if (null !== $finding) {
            $findings[] = $finding;
        }

        foreach ($product->variants as $variant) {
            $finding = $this->checkVariant($product, $variant);

            if (null !== $finding) {
                $findings[] = $finding;
            }
        }

        return $findings;
    }

    /**
     * Checks the product-level data; null when it passes or the rule does not read it.
     */
    protected function checkProduct(Product $product): ?Finding
    {
        return null;
    }

    /**
     * Checks one variant; null when it passes or the rule does not read it.
     */
    protected function checkVariant(Product $product, Variant $variant): ?Finding
    {
        return null;
    }

    /**
     * Finding for a product, or for one of its variants.
     */
    protected function finding(Product $product, ?Variant $variant = null, ?string $detail = null): Finding
    {
        return new Finding($this->code(), $product->id, $product->name, $variant?->id, $variant?->name, $detail);
    }

    /**
     * Whether the product is a standard one (its variants are the plugin's
     * simple products and variations; external products are left out).
     */
    protected static function isStandard(Product $product): bool
    {
        return ProductType::Standard === $product->type;
    }

    /**
     * Number stored in a field, or null when empty or not numeric.
     */
    protected static function number(?string $value): ?float
    {
        $value = trim((string) $value);

        return is_numeric($value) ? (float) $value : null;
    }
}
