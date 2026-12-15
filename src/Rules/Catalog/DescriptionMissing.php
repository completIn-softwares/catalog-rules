<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Product whose description has no text once the HTML is removed (tags,
 * entities, whitespace and non-breaking spaces). Skipped when the platform
 * has no description field.
 */
final class DescriptionMissing extends CatalogRule
{
    public const CODE = 'description_missing';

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
        if (null === $product->description) {
            return null;
        }

        $text = html_entity_decode(strip_tags($product->description), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return '' === trim(str_replace("\u{00A0}", ' ', $text)) ? $this->finding($product) : null;
    }
}
