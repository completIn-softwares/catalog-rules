<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Gtin;

/**
 * Sorts a stored GTIN into one verdict, in this order: missing, bad format,
 * wrong check digit, restricted prefix, valid. Each GTIN rule reports one
 * verdict, so a GTIN gets at most one finding, whichever rules are on.
 */
final class Gtin
{
    public const MISSING = 'missing';
    public const FORMAT = 'format';
    public const CHECK_DIGIT = 'check_digit';
    public const RESTRICTED = 'restricted';
    public const VALID = 'valid';

    /**
     * GTIN-8, GTIN-12 (UPC-A), GTIN-13 (EAN-13) and GTIN-14.
     */
    public const LENGTHS = [8, 12, 13, 14];

    /**
     * Restricted circulation prefixes (GS1 General Specifications): RCN-8
     * for 8-digit codes; 02, 04 and 20-29 for the others, read in their
     * 13-digit form (a UPC gains a leading 0, a GTIN-14 loses its indicator
     * digit).
     */
    public const RESTRICTED_PREFIXES = [
        8 => ['0', '2'],
        13 => ['02', '04', '2'],
    ];

    /**
     * Verdict for a stored value: one of the verdict constants.
     */
    public static function classify(string $value): string
    {
        $code = trim($value);

        return match (true) {
            '' === $code => self::MISSING,
            !self::isWellFormed($code) => self::FORMAT,
            !self::hasValidCheckDigit($code) => self::CHECK_DIGIT,
            self::isRestricted($code) => self::RESTRICTED,
            default => self::VALID,
        };
    }

    /**
     * Only ASCII digits, a GTIN length, and not all zeros. Hyphens, spaces
     * and the ISBN-10 "X" fail: the NF-e and marketplaces take digits only.
     */
    public static function isWellFormed(string $code): bool
    {
        return 1 === preg_match('/\A[0-9]+\z/', $code)
            && in_array(strlen($code), self::LENGTHS, true)
            && '' !== trim($code, '0');
    }

    /**
     * GS1 modulo 10 check digit of the digits before it: weight 3 on the
     * digit next to the check digit, then 1 and 3 alternately to the left.
     *
     * @param string $digits Digits without the check digit.
     */
    public static function checkDigit(string $digits): int
    {
        $sum = 0;
        $weight = 3;

        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $sum += (int) $digits[$i] * $weight;
            $weight = 4 - $weight;
        }

        return (10 - $sum % 10) % 10;
    }

    /**
     * Whether the last digit of a well-formed code is the GS1 check digit of the others.
     */
    public static function hasValidCheckDigit(string $code): bool
    {
        return (int) substr($code, -1) === self::checkDigit(substr($code, 0, -1));
    }

    /**
     * Whether a well-formed code is for restricted circulation (in-store,
     * scale or company-internal numbers), not a global trade item number.
     */
    public static function isRestricted(string $code): bool
    {
        $length = strlen($code);
        $form = match ($length) {
            8 => $code,
            12 => '0' . $code,
            14 => substr($code, 1),
            default => $code,
        };

        foreach (self::RESTRICTED_PREFIXES[8 === $length ? 8 : 13] as $prefix) {
            if (str_starts_with($form, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
