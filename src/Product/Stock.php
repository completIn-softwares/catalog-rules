<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Product;

/**
 * Managed stock. Absent (null) where the stock is not managed.
 */
final class Stock
{
    /**
     * @param int|float $quantity Quantity on hand; negative when oversold.
     */
    public function __construct(public readonly int|float $quantity)
    {
    }
}
