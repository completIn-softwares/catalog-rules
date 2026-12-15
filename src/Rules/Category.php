<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules;

/**
 * Groups of rules.
 */
final class Category
{
    public const FISCAL = 'fiscal';
    public const GTIN = 'gtin';
    public const LOGISTICS = 'logistics';
    public const CATALOG = 'catalog';

    public const ALL = [self::FISCAL, self::GTIN, self::LOGISTICS, self::CATALOG];
}
