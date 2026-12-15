<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules;

/**
 * One problem a rule found on a product or on one of its variants. The
 * detail is language-neutral (e.g. "500 kg"); consumers label and store it.
 */
final class Finding
{
    /**
     * @param string      $type        Rule code (e.g. "sku_missing").
     * @param string      $productId   Product ID.
     * @param string      $productName Product name.
     * @param string|null $variantId   Variant ID; null for a product-level finding.
     * @param string|null $variantName Variant name; null for a product-level finding or a product's only variant.
     * @param string|null $detail      Language-neutral detail, if any.
     */
    public function __construct(
        public readonly string $type,
        public readonly string $productId,
        public readonly string $productName,
        public readonly ?string $variantId = null,
        public readonly ?string $variantName = null,
        public readonly ?string $detail = null,
    ) {
    }

    /**
     * Identity used to match a stored finding: "type|productId|variantId",
     * with an empty variant part for a product-level finding.
     */
    public function identity(): string
    {
        return $this->type . '|' . $this->productId . '|' . ($this->variantId ?? '');
    }
}
