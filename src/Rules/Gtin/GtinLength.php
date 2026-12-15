<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Gtin;

use CompletIn\CatalogRules\Rules\Severity;

/**
 * GTIN that is not 8, 12, 13 or 14 digits: wrong length, hyphens, letters
 * (the ISBN-10 "X") or all zeros.
 */
final class GtinLength extends GtinRule
{
    public const CODE = 'gtin_length';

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
        return Severity::ERROR;
    }

    /**
     * {@inheritDoc}
     */
    protected function verdict(): string
    {
        return Gtin::FORMAT;
    }
}
