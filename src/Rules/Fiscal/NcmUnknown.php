<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Fiscal;

use CompletIn\CatalogRules\Rules\Severity;

/**
 * NCM that is not in the table or not in force today. Runs only once a
 * table load finished.
 */
final class NcmUnknown extends FiscalRule
{
    public const CODE = 'ncm_unknown';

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
        return Ncm::UNKNOWN;
    }
}
