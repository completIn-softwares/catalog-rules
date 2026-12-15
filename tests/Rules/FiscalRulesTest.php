<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Category;
use CompletIn\CatalogRules\Rules\Fiscal\FiscalRule;
use CompletIn\CatalogRules\Rules\Fiscal\Ncm;
use CompletIn\CatalogRules\Rules\Fiscal\NcmFormat;
use CompletIn\CatalogRules\Rules\Fiscal\NcmMissing;
use CompletIn\CatalogRules\Rules\Fiscal\NcmUnknown;
use CompletIn\CatalogRules\Rules\Severity;
use CompletIn\CatalogRules\Tests\Support\FakeNcmTable;
use CompletIn\CatalogRules\Tests\Support\ProductBuilder as P;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The NCM classifier and the cases of ncm_missing, ncm_format and ncm_unknown.
 */
final class FiscalRulesTest extends TestCase
{
    private const TODAY = 1_796_947_200; // 2026-12-11 00:00 UTC.

    private const TABLE = [
        '61091000' => ['2022-04-01', null],
        '01012100' => ['2022-04-01', '2026-12-10'],
        '61099000' => ['2027-01-01', null],
    ];

    /**
     * Values and their verdicts with a loaded table.
     *
     * @return array<string, array{string, string}>
     */
    public static function values(): array
    {
        return [
            'with dots' => ['6109.10.00', Ncm::VALID],
            'digits only' => ['61091000', Ncm::VALID],
            'surrounding spaces' => [" 6109.10.00\n", Ncm::VALID],
            'empty' => ['', Ncm::MISSING],
            'spaces only' => ['  ', Ncm::MISSING],
            '7 digits' => ['6109100', Ncm::FORMAT],
            '9 digits' => ['610910000', Ncm::FORMAT],
            'hyphens' => ['6109-10-00', Ncm::FORMAT],
            'inner space' => ['6109 1000', Ncm::FORMAT],
            'letters' => ['NCM 61091000', Ncm::FORMAT],
            '6-digit HS code' => ['6109.10', Ncm::FORMAT],
            'not in the table' => ['99999999', Ncm::UNKNOWN],
            'all zeros' => ['00000000', Ncm::UNKNOWN],
            'ended yesterday' => ['0101.21.00', Ncm::UNKNOWN],
            'starts next month' => ['6109.90.00', Ncm::UNKNOWN],
        ];
    }

    #[DataProvider('values')]
    public function testClassify(string $value, string $verdict): void
    {
        $this->assertSame($verdict, $this->ncm()->classify($value));
    }

    public function testCode(): void
    {
        $this->assertSame('61091000', Ncm::code(' 6109.10.00 '));
        $this->assertNull(Ncm::code('6109-10-00'));
    }

    public function testBeforeATableIsLoadedNoCodeIsUnknown(): void
    {
        $ncm = new Ncm(new FakeNcmTable([], false), static fn (): int => self::TODAY);

        $this->assertSame(Ncm::VALID, $ncm->classify('99999999'));
        $this->assertSame(Ncm::FORMAT, $ncm->classify('9999'));
    }

    public function testNcmMissing(): void
    {
        $rule = new NcmMissing($this->ncm());

        $findings = $rule->check(P::simple(['ncm' => '']));
        $this->assertCount(1, $findings);
        $this->assertNull($findings[0]->detail);
        $this->assertSame('11', $rule->check(P::variation(['ncm' => '']))[0]->variantId);
        $this->assertSame([], $rule->check(P::simple(['ncm' => '61091000'])));
        $this->assertSame([], $rule->check(P::simple(['ncm' => '6109'])), 'a bad format is ncm_format\'s');
    }

    public function testNcmFormat(): void
    {
        $rule = new NcmFormat($this->ncm());

        $this->assertSame('6109-10-00', $rule->check(P::simple(['ncm' => ' 6109-10-00 ']))[0]->detail);
        $this->assertSame([], $rule->check(P::simple(['ncm' => '6109.10.00'])));
        $this->assertSame([], $rule->check(P::simple(['ncm' => '99999999'])), 'an unknown code is ncm_unknown\'s');
    }

    public function testNcmUnknown(): void
    {
        $rule = new NcmUnknown($this->ncm());

        $this->assertSame('9999.99.99', $rule->check(P::simple(['ncm' => '9999.99.99']))[0]->detail);
        $this->assertCount(1, $rule->check(P::variation(['ncm' => '01012100'])), 'no longer in force');
        $this->assertSame([], $rule->check(P::simple(['ncm' => '61091000'])));
    }

    public function testSeveritiesAndCategory(): void
    {
        foreach ($this->rules() as $rule) {
            $this->assertSame(Severity::ERROR, $rule->severity(), $rule->code());
            $this->assertSame(Category::FISCAL, $rule->category(), $rule->code());
        }
    }

    public function testNoFiscalRuleRunsWithoutASource(): void
    {
        foreach ($this->rules() as $rule) {
            $this->assertSame([], $rule->check(P::simple(['ncm' => null])), $rule->code());
        }
    }

    public function testAProductGetsAtMostOneNcmFinding(): void
    {
        foreach (self::values() as $case => [$value, $verdict]) {
            $expected = Ncm::VALID === $verdict ? 0 : 1;

            $this->assertSame($expected, $this->countFindings(P::simple(['ncm' => $value])), "{$case} on a simple product");
            $this->assertSame($expected, $this->countFindings(P::variation(['ncm' => $value])), "{$case} on a variation");
        }
    }

    private function countFindings(Product $product): int
    {
        return array_sum(array_map(static fn (FiscalRule $rule): int => count($rule->check($product)), $this->rules()));
    }

    /**
     * @return list<FiscalRule>
     */
    private function rules(): array
    {
        $ncm = $this->ncm();

        return [new NcmMissing($ncm), new NcmFormat($ncm), new NcmUnknown($ncm)];
    }

    /**
     * Validation over a loaded table, on 2026-12-11.
     */
    private function ncm(): Ncm
    {
        return new Ncm(new FakeNcmTable(self::TABLE), static fn (): int => self::TODAY);
    }
}
