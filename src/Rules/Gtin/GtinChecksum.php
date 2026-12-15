<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Gtin;

use CompletIn\CatalogRules\Rules\Severity;

/**
 * GTIN whose last digit is not its GS1 modulo 10 check digit: usually a
 * typo.
 */
final class GtinChecksum extends GtinRule
{
    public const CODE = 'gtin_checksum';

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
        return Gtin::CHECK_DIGIT;
    }
}
