<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Ncm;

/**
 * What the fiscal rules ask the NCM table. Consumers implement it over
 * their own storage.
 */
interface NcmLookup
{
    /**
     * Whether a complete table is in place (a load finished at least once).
     */
    public function loaded(): bool;

    /**
     * Whether an 8-digit code exists and is in force on a date.
     *
     * @param string $code 8 digits.
     * @param string $date Y-m-d.
     */
    public function current(string $code, string $date): bool;
}
