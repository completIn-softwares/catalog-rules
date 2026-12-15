<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Rules\Gtin\Gtin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Valid and invalid codes of each length. The codes in VALID are published
 * examples (GS1, barcode references), not output of the code under test.
 */
final class GtinTest extends TestCase
{
    private const VALID = [
        8 => '73513537',
        12 => '036000291452',
        13 => '4006381333931',
        14 => '10614141000415',
    ];

    /**
     * Codes and their verdicts.
     *
     * @return array<string, array{string, string}>
     */
    public static function codes(): array
    {
        return [
            'GTIN-8' => ['73513537', Gtin::VALID],
            'GTIN-12 (UPC-A)' => ['036000291452', Gtin::VALID],
            'GTIN-13 (EAN-13)' => ['4006381333931', Gtin::VALID],
            'GTIN-14' => ['10614141000415', Gtin::VALID],
            'ISBN-13' => ['9788533302273', Gtin::VALID],
            'GTIN-13 prefix 789 (Brazil)' => ['7891000315507', Gtin::VALID],
            'surrounding whitespace' => [" 4006381333931\n", Gtin::VALID],
            'empty' => ['', Gtin::MISSING],
            'whitespace only' => ['   ', Gtin::MISSING],
            'GTIN-8 wrong check digit' => ['73513538', Gtin::CHECK_DIGIT],
            'GTIN-12 wrong check digit' => ['036000291453', Gtin::CHECK_DIGIT],
            'GTIN-13 wrong check digit' => ['4006381333932', Gtin::CHECK_DIGIT],
            'GTIN-14 wrong check digit' => ['10614141000416', Gtin::CHECK_DIGIT],
            'scale code, wrong check digit' => ['2001234000007', Gtin::CHECK_DIGIT],
            '10 digits' => ['4006381333', Gtin::FORMAT],
            '11 digits (UPC lost its 0)' => ['36000291452', Gtin::FORMAT],
            '15 digits' => ['040063813339310', Gtin::FORMAT],
            'hyphenated ISBN-13' => ['978-85-333-0227-3', Gtin::FORMAT],
            'ISBN-10 with X' => ['853330227X', Gtin::FORMAT],
            'inner space' => ['4006381 333931', Gtin::FORMAT],
            'letters' => ['SEM GTIN', Gtin::FORMAT],
            'all zeros' => ['0000000000000', Gtin::FORMAT],
            'non-ASCII digits' => ['４００６３８１３３３９３１', Gtin::FORMAT],
            'trailing newline inside' => ["4006381333931\n1", Gtin::FORMAT],
            'RCN-8 prefix 0' => ['01234565', Gtin::RESTRICTED],
            'RCN-8 prefix 2' => ['20123451', Gtin::RESTRICTED],
            'GTIN-13 prefix 20 (scale)' => ['2001234000000', Gtin::RESTRICTED],
            'GTIN-13 prefix 29' => ['2912345000004', Gtin::RESTRICTED],
            'GTIN-13 prefix 02' => ['0212345000007', Gtin::RESTRICTED],
            'GTIN-13 prefix 04' => ['0412345000001', Gtin::RESTRICTED],
            'UPC number system 2' => ['212345000007', Gtin::RESTRICTED],
            'UPC number system 4' => ['412345000001', Gtin::RESTRICTED],
            'GTIN-14 over a prefix 20 body' => ['12001234000007', Gtin::RESTRICTED],
            'GTIN-8 prefix 7 is global' => ['73513537', Gtin::VALID],
            'GTIN-13 prefix 03 is global' => ['0312345000004', Gtin::VALID],
            'GTIN-14 over a prefix 06 body' => ['10614141000415', Gtin::VALID],
        ];
    }

    #[DataProvider('codes')]
    public function testClassify(string $code, string $verdict): void
    {
        $this->assertSame($verdict, Gtin::classify($code));
    }

    public function testCheckDigitOfPublishedCodes(): void
    {
        foreach (self::VALID as $length => $code) {
            $this->assertSame((int) substr($code, -1), Gtin::checkDigit(substr($code, 0, -1)), "GTIN-{$length}");
        }
    }

    public function testEveryOtherCheckDigitIsWrong(): void
    {
        foreach (self::VALID as $length => $code) {
            for ($digit = 0; $digit <= 9; $digit++) {
                $changed = substr($code, 0, -1) . $digit;

                if ($changed !== $code) {
                    $this->assertSame(Gtin::CHECK_DIGIT, Gtin::classify($changed), "GTIN-{$length} ending in {$digit}");
                }
            }
        }
    }

    public function testASingleWrongDigitIsCaughtAnywhere(): void
    {
        foreach (self::VALID as $length => $code) {
            for ($i = 0; $i < $length - 1; $i++) {
                $changed = $code;
                $changed[$i] = (string) (((int) $code[$i] + 1) % 10);

                $this->assertFalse(Gtin::hasValidCheckDigit($changed), "GTIN-{$length} with digit {$i} changed");
            }
        }
    }

    public function testLeadingZerosKeepTheCheckDigit(): void
    {
        foreach ([self::VALID[8], self::VALID[12], self::VALID[13]] as $code) {
            $this->assertTrue(Gtin::hasValidCheckDigit(str_pad($code, 14, '0', STR_PAD_LEFT)), $code);
        }
    }
}
