<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Product with an empty SEO title or SEO description. A field the platform
 * does not have (null) is skipped. One finding per product; the detail
 * lists what is missing: "title", "description" or "title,description".
 */
final class SeoMissing extends CatalogRule
{
    public const CODE = 'seo_missing';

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
        $fields = ['title' => $product->seoTitle, 'description' => $product->seoDescription];
        $missing = array_keys(array_filter($fields, static fn (?string $value): bool => null !== $value && '' === trim($value)));

        return [] === $missing ? null : $this->finding($product, null, implode(',', $missing));
    }
}
