<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Fiscal;

use CompletIn\CatalogRules\Rules\Severity;

/**
 * NCM that is not 8 digits once the dots are removed.
 */
final class NcmFormat extends FiscalRule
{
    public const CODE = 'ncm_format';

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
        return Ncm::FORMAT;
    }
}
