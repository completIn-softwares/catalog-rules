<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Product;

/**
 * How a product is sold. A standard product is sold through its variants
 * (one for a product without options); a grouped product only lists other
 * products; an external product is sold on another site.
 */
enum ProductType: string
{
    case Standard = 'standard';
    case Grouped = 'grouped';
    case External = 'external';
}
