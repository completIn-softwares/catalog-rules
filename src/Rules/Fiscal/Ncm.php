<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Fiscal;

use CompletIn\CatalogRules\Ncm\NcmLookup;

/**
 * Sorts a stored NCM into one verdict, in this order: missing, bad format
 * (not 8 digits once the dots are removed), unknown (not in the table or
 * not in force today, UTC), valid. Each fiscal rule reports one verdict, so
 * an NCM gets at most one finding. Before a table is loaded no code is
 * unknown.
 */
final class Ncm
{
    public const MISSING = 'missing';
    public const FORMAT = 'format';
    public const UNKNOWN = 'unknown';
    public const VALID = 'valid';

    /**
     * @var callable(): int
     */
    private $clock;

    /**
     * @param NcmLookup     $table NCM table.
     * @param callable|null $clock Returns the current Unix time (time() by default).
     */
    public function __construct(private NcmLookup $table, ?callable $clock = null)
    {
        $this->clock = $clock ?? 'time';
    }

    /**
     * Verdict for a stored value: one of the verdict constants.
     */
    public function classify(string $value): string
    {
        $value = trim($value);

        if ('' === $value) {
            return self::MISSING;
        }

        $code = self::code($value);

        if (null === $code) {
            return self::FORMAT;
        }

        if ($this->table->loaded() && !$this->table->current($code, gmdate('Y-m-d', (int) ($this->clock)()))) {
            return self::UNKNOWN;
        }

        return self::VALID;
    }

    /**
     * The 8 digits of a value written with or without dots (6109.10.00), or
     * null when it is anything else.
     */
    public static function code(string $value): ?string
    {
        $code = str_replace('.', '', trim($value));

        return 1 === preg_match('/\A[0-9]{8}\z/', $code) ? $code : null;
    }
}
