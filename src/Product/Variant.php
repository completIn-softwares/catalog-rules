<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Product;

/**
 * One sellable item of a product. Values are effective (a variant without
 * its own weight carries the one it inherits), except the SKU and the
 * GTIN, which are the variant's own.
 */
final class Variant
{
    /**
     * @param string      $id         Platform ID.
     * @param string|null $name       Option label (e.g. "Tamanho M"); null for a product's only variant.
     * @param bool        $ships      Whether it is shipped (neither virtual nor downloadable).
     * @param string      $sku        The variant's own SKU ('' when it has none).
     * @param string|null $gtin       The variant's own GTIN; null when the platform has no GTIN field.
     * @param string|null $price      Active price as the platform stores it (WooCommerce: _price,
     *                                the sale price while a sale is on), never one recomputed from the
     *                                sale dates: sale_expired catches a price stuck at the sale value.
     * @param string|null $salePrice  Sale price, as a decimal string; null or '' when there is none.
     * @param int|null    $saleEndsAt End of the scheduled sale (Unix time); null when none.
     * @param string      $weight     Weight in the consumer's weight unit ('' when none).
     * @param string      $length     Length in the consumer's dimension unit ('' when none).
     * @param string      $width      Width in the consumer's dimension unit ('' when none).
     * @param string      $height     Height in the consumer's dimension unit ('' when none).
     * @param Stock|null  $stock      Stock managed at the variant level; null when not managed here.
     * @param string|null $ncm        Effective NCM (a variation inherits its parent's); null when the
     *                                platform has no NCM source.
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $name,
        public readonly bool $ships,
        public readonly string $sku,
        public readonly ?string $gtin,
        public readonly ?string $price,
        public readonly ?string $salePrice,
        public readonly ?int $saleEndsAt,
        public readonly string $weight,
        public readonly string $length,
        public readonly string $width,
        public readonly string $height,
        public readonly ?Stock $stock,
        public readonly ?string $ncm,
    ) {
    }
}
