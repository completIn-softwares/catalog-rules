<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Product;

/**
 * A product as the rules read it, mapped by the consumer from its platform.
 * A null optional field means the platform has no such field (or no value
 * at that level), and the rules that read it skip the product.
 */
final class Product
{
    /**
     * @param string        $id             Platform ID.
     * @param string        $name           Name, in the store's main language.
     * @param ProductType   $type           How the product is sold.
     * @param bool          $hasImage       Whether the product has a main image.
     * @param list<string>  $categoryIds    Categories, without the platform's default category.
     * @param string|null   $description    Description (HTML allowed); null when the platform has none.
     * @param string|null   $seoTitle       SEO title; null when the platform has none.
     * @param string|null   $seoDescription SEO description; null when the platform has none.
     * @param string|null   $brand          Brand; null when the platform has none.
     * @param string|null   $sku            Product-level SKU, only for a WooCommerce variable parent; null for a
     *                                       product whose only variant carries it (else it is checked twice).
     * @param string|null   $gtin           Product-level GTIN, only for a WooCommerce variable parent or grouped
     *                                       product; null otherwise, as for sku.
     * @param Stock|null    $stock          Product-level managed stock, only for a WooCommerce variable parent;
     *                                       null otherwise, as for sku.
     * @param list<Variant> $variants       Sellable variants; exactly one for a product without options, none for a grouped one.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly ProductType $type,
        public readonly bool $hasImage,
        public readonly array $categoryIds,
        public readonly ?string $description,
        public readonly ?string $seoTitle,
        public readonly ?string $seoDescription,
        public readonly ?string $brand,
        public readonly ?string $sku,
        public readonly ?string $gtin,
        public readonly ?Stock $stock,
        public readonly array $variants,
    ) {
    }
}
