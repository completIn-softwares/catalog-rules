<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;

/**
 * One verification with a stable code. A rule only reads the product:
 * detecting never changes it.
 */
interface Rule
{
    /**
     * Stable code, also the finding type (e.g. "weight_missing").
     */
    public function code(): string;

    /**
     * One of the Severity constants.
     */
    public function severity(): string;

    /**
     * One of the Category constants.
     */
    public function category(): string;

    /**
     * Checks a product and its variants.
     *
     * @return list<Finding> The problems found; empty when the rule does not apply or passes.
     */
    public function check(Product $product): array;
}
