<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Category;
use CompletIn\CatalogRules\Rules\Gtin\Gtin;
use CompletIn\CatalogRules\Rules\Gtin\GtinChecksum;
use CompletIn\CatalogRules\Rules\Gtin\GtinInternalPrefix;
use CompletIn\CatalogRules\Rules\Gtin\GtinLength;
use CompletIn\CatalogRules\Rules\Gtin\GtinMissing;
use CompletIn\CatalogRules\Rules\Gtin\GtinRule;
use CompletIn\CatalogRules\Rules\Severity;
use CompletIn\CatalogRules\Tests\Support\ProductBuilder as P;
use PHPUnit\Framework\TestCase;

/**
 * Valid and invalid cases of gtin_length, gtin_checksum,
 * gtin_internal_prefix and gtin_missing.
 */
final class GtinRulesTest extends TestCase
{
    public function testGtinLength(): void
    {
        $rule = new GtinLength();

        $this->assertSame('978-85-333-0227-3', $rule->check(P::simple(['gtin' => '978-85-333-0227-3']))[0]->detail);
        $this->assertCount(1, $rule->check(P::simple(['gtin' => '853330227X'])), 'ISBN-10');
        $this->assertCount(1, $rule->check(P::simple(['gtin' => '4006381333'])), '10 digits');
        $this->assertSame([], $rule->check(P::simple(['gtin' => '9788533302273'])));
        $this->assertSame([], $rule->check(P::simple(['gtin' => ''])), 'a missing GTIN is gtin_missing\'s');
    }

    public function testGtinChecksum(): void
    {
        $rule = new GtinChecksum();

        $this->assertSame('4006381333932', $rule->check(P::simple(['gtin' => ' 4006381333932 ']))[0]->detail);
        $this->assertCount(1, $rule->check(P::variation(['gtin' => '73513538'])));
        $this->assertSame([], $rule->check(P::simple(['gtin' => '4006381333931'])));
        $this->assertSame([], $rule->check(P::simple(['gtin' => '40063813339'])), 'wrong length is gtin_length\'s');
    }

    public function testGtinInternalPrefix(): void
    {
        $rule = new GtinInternalPrefix();

        $this->assertSame('2001234000000', $rule->check(P::simple(['gtin' => '2001234000000']))[0]->detail);
        $this->assertCount(1, $rule->check(P::simple(['gtin' => '20123451'])), 'RCN-8');
        $this->assertSame([], $rule->check(P::simple(['gtin' => '7891000315507'])));
        $this->assertSame([], $rule->check(P::simple(['gtin' => '2001234000007'])), 'a wrong check digit is gtin_checksum\'s');
    }

    public function testGtinMissing(): void
    {
        $rule = new GtinMissing();

        $missing = $rule->check(P::simple(['gtin' => '']));
        $this->assertCount(1, $missing);
        $this->assertNull($missing[0]->detail);
        $this->assertSame('1', $missing[0]->variantId);
        $this->assertCount(1, $rule->check(P::simple(['gtin' => '  '])));
        $this->assertSame(['11'], self::variantIds($rule->check(P::variation(['gtin' => '']))), 'a variation needs its own GTIN');
        $this->assertSame([], $rule->check(P::simple(['gtin' => '4006381333931'])));
        $this->assertSame([], $rule->check(P::variable(['gtin' => ''])), 'the variations carry the GTINs');
        $this->assertSame([], $rule->check(P::grouped(['gtin' => ''])), 'a grouped product is not sold as an item');
    }

    public function testAFilledProductLevelGtinIsValidated(): void
    {
        $finding = (new GtinChecksum())->check(P::variable(['gtin' => '4006381333932']));

        $this->assertCount(1, $finding);
        $this->assertNull($finding[0]->variantId);
        $this->assertSame('10', $finding[0]->productId);
        $this->assertCount(1, (new GtinLength())->check(P::grouped(['gtin' => '123'])));
    }

    public function testEachVariantIsReportedOnItsOwn(): void
    {
        $product = P::variable([], [
            P::variant(['id' => '11', 'name' => 'S', 'gtin' => '']),
            P::variant(['id' => '12', 'name' => 'M', 'gtin' => '4006381333931']),
            P::variant(['id' => '13', 'name' => 'L', 'gtin' => ' ']),
        ]);

        $findings = (new GtinMissing())->check($product);

        $this->assertSame(['11', '13'], self::variantIds($findings));
        $this->assertSame(['S', 'L'], array_map(static fn ($f) => $f->variantName, $findings));
        $this->assertSame('Product 10', $findings[0]->productName);
    }

    public function testSeveritiesAndCategory(): void
    {
        $expected = [
            'gtin_length' => Severity::ERROR,
            'gtin_checksum' => Severity::ERROR,
            'gtin_internal_prefix' => Severity::WARNING,
            'gtin_missing' => Severity::TIP,
        ];

        foreach ($this->rules() as $rule) {
            $this->assertSame($expected[$rule->code()], $rule->severity(), $rule->code());
            $this->assertSame(Category::GTIN, $rule->category(), $rule->code());
        }
    }

    public function testNoGtinRuleRunsWithoutTheField(): void
    {
        foreach ($this->rules() as $rule) {
            $this->assertSame([], $rule->check(P::simple(['gtin' => null])), $rule->code());
            $this->assertSame([], $rule->check(P::variation(['gtin' => null], ['gtin' => null])), $rule->code());
            $this->assertSame([], $rule->check(P::grouped(['gtin' => null])), $rule->code());
        }
    }

    public function testAGtinGetsAtMostOneFinding(): void
    {
        foreach (GtinTest::codes() as $case => [$code, $verdict]) {
            $products = [
                'simple' => P::simple(['gtin' => $code]),
                'variable' => P::variable(['gtin' => $code]),
                'grouped' => P::grouped(['gtin' => $code]),
                'external' => P::external(['gtin' => $code]),
            ];

            foreach ($products as $type => $product) {
                $this->assertLessThanOrEqual(1, $this->countFindings($product), "{$case} on {$type}");
            }

            $expected = Gtin::VALID === $verdict ? 0 : 1;
            $this->assertSame($expected, $this->countFindings(P::simple(['gtin' => $code])), "{$case} on a simple product");
            $this->assertSame($expected, $this->countFindings(P::variation(['gtin' => $code])), "{$case} on a variation");
        }
    }

    private function countFindings(Product $product): int
    {
        return array_sum(array_map(static fn (GtinRule $rule): int => count($rule->check($product)), $this->rules()));
    }

    /**
     * @return list<GtinRule>
     */
    private function rules(): array
    {
        return [new GtinLength(), new GtinChecksum(), new GtinInternalPrefix(), new GtinMissing()];
    }

    /**
     * @param list<\CompletIn\CatalogRules\Finding> $findings
     * @return list<?string>
     */
    private static function variantIds(array $findings): array
    {
        return array_map(static fn ($finding): ?string => $finding->variantId, $findings);
    }
}
