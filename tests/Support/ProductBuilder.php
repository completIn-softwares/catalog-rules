<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Support;

use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\ProductType;
use CompletIn\CatalogRules\Product\Variant;

/**
 * Clean products for rule tests (each passes every rule); tests override
 * the fields they care about, by constructor parameter name.
 */
final class ProductBuilder
{
    /**
     * Standard product with one variant (the plugin's simple product).
     *
     * @param array<string, mixed> $variant Variant fields to override.
     * @param array<string, mixed> $product Product fields to override.
     */
    public static function simple(array $variant = [], array $product = []): Product
    {
        return self::product($product + ['variants' => [self::variant($variant)]]);
    }

    /**
     * Standard product with product-level SKU and GTIN (the plugin's
     * variable parent) and two clean variants, unless given.
     *
     * @param array<string, mixed> $product  Product fields to override.
     * @param list<Variant>|null   $variants Variants.
     */
    public static function variable(array $product = [], ?array $variants = null): Product
    {
        return self::product($product + [
            'id' => '10',
            'name' => 'Product 10',
            'sku' => 'PARENT',
            'gtin' => '',
            'variants' => $variants ?? [
                self::variant(['id' => '11', 'name' => 'S', 'sku' => 'V-S']),
                self::variant(['id' => '12', 'name' => 'M', 'sku' => 'V-M']),
            ],
        ]);
    }

    /**
     * Clean variable product whose only variant (id "11") has some fields
     * overridden (the plugin's variation).
     *
     * @param array<string, mixed> $variant Variant fields to override.
     * @param array<string, mixed> $parent  Product fields to override.
     */
    public static function variation(array $variant = [], array $parent = []): Product
    {
        return self::variable($parent, [self::variant($variant + ['id' => '11', 'name' => 'S', 'sku' => 'V-S'])]);
    }

    /**
     * Grouped product: no variants.
     *
     * @param array<string, mixed> $product Product fields to override.
     */
    public static function grouped(array $product = []): Product
    {
        return self::product($product + [
            'id' => '20',
            'name' => 'Product 20',
            'type' => ProductType::Grouped,
            'variants' => [],
        ]);
    }

    /**
     * External product with one variant.
     *
     * @param array<string, mixed> $variant Variant fields to override.
     * @param array<string, mixed> $product Product fields to override.
     */
    public static function external(array $variant = [], array $product = []): Product
    {
        return self::simple($variant, $product + ['id' => '30', 'name' => 'Product 30', 'type' => ProductType::External]);
    }

    /**
     * Any product, from the clean defaults.
     *
     * @param array<string, mixed> $fields Fields to override.
     */
    public static function product(array $fields = []): Product
    {
        return new Product(...array_merge([
            'id' => '1',
            'name' => 'Product 1',
            'type' => ProductType::Standard,
            'hasImage' => true,
            'categoryIds' => ['15'],
            'description' => '<p>A cotton T-shirt.</p>',
            'seoTitle' => 'Cotton T-shirt',
            'seoDescription' => 'A cotton T-shirt.',
            'brand' => 'CompletIn',
            'sku' => null,
            'gtin' => null,
            'stock' => null,
            'variants' => [self::variant()],
        ], $fields));
    }

    /**
     * A clean variant.
     *
     * @param array<string, mixed> $fields Fields to override.
     */
    public static function variant(array $fields = []): Variant
    {
        return new Variant(...array_merge([
            'id' => '1',
            'name' => null,
            'ships' => true,
            'sku' => 'SKU-1',
            'gtin' => '4006381333931',
            'price' => '10',
            'salePrice' => null,
            'saleEndsAt' => null,
            'weight' => '1',
            'length' => '10',
            'width' => '10',
            'height' => '10',
            'stock' => null,
            'ncm' => '6109.10.00',
        ], $fields));
    }
}
