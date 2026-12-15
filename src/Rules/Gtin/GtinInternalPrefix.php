<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Gtin;

use CompletIn\CatalogRules\Rules\Severity;

/**
 * Valid GTIN with a restricted circulation prefix (scale, in-store or
 * company-internal numbers): not a global trade item number.
 */
final class GtinInternalPrefix extends GtinRule
{
    public const CODE = 'gtin_internal_prefix';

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
        return Severity::WARNING;
    }

    /**
     * {@inheritDoc}
     */
    protected function verdict(): string
    {
        return Gtin::RESTRICTED;
    }
}
