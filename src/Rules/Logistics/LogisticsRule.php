<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Logistics;

use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\BaseRule;
use CompletIn\CatalogRules\Rules\Category;
use CompletIn\CatalogRules\Rules\Units;

/**
 * Weight and dimensions feed the shipping quote. They are checked on the
 * shipped variants of standard products (effective values), never on
 * external or grouped products nor at the product level.
 */
abstract class LogisticsRule extends BaseRule
{
    /**
     * @param Units $units Store units.
     */
    public function __construct(protected Units $units)
    {
    }

    /**
     * {@inheritDoc}
     */
    public function category(): string
    {
        return Category::LOGISTICS;
    }

    /**
     * Whether the rule checks this variant.
     */
    protected function applies(Product $product, Variant $variant): bool
    {
        return self::isStandard($product) && $variant->ships;
    }

    /**
     * Length, width and height as stored.
     *
     * @return list<string>
     */
    protected static function dimensions(Variant $variant): array
    {
        return [$variant->length, $variant->width, $variant->height];
    }

    /**
     * "L × W × H unit", with a dash for a missing value.
     */
    protected function dimensionsDetail(Variant $variant): string
    {
        $values = array_map(
            static fn (string $value): string => (self::number($value) ?? 0.0) > 0 ? trim($value) : '—',
            self::dimensions($variant)
        );

        return implode(' × ', $values) . ' ' . $this->units->dimensionUnit;
    }
}
