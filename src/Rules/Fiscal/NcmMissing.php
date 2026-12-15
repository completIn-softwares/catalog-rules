<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Fiscal;

use CompletIn\CatalogRules\Rules\Severity;

/**
 * Shipped variant without an NCM: the NF-e cannot be issued.
 */
final class NcmMissing extends FiscalRule
{
    public const CODE = 'ncm_missing';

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
        return Ncm::MISSING;
    }
}
