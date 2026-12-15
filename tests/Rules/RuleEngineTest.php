<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Rules\RuleEngine;
use CompletIn\CatalogRules\Rules\RuleSet;
use CompletIn\CatalogRules\Rules\Scorer;
use CompletIn\CatalogRules\Rules\Severity;
use CompletIn\CatalogRules\Rules\Units;
use CompletIn\CatalogRules\Tests\Support\ProductBuilder as P;
use PHPUnit\Framework\TestCase;

/**
 * Rule engine, rule set, scorer, severities and units: disabled rules do
 * not run; scores follow the approved weights.
 */
final class RuleEngineTest extends TestCase
{
    private const CODES = [
        'ncm_missing',
        'ncm_format',
        'ncm_unknown',
        'gtin_length',
        'gtin_checksum',
        'gtin_internal_prefix',
        'gtin_missing',
        'weight_missing',
        'dimensions_missing',
        'weight_suspicious',
        'dimensions_suspicious',
        'sku_missing',
        'price_missing',
        'sale_expired',
        'image_missing',
        'category_default',
        'stock_negative',
        'description_missing',
        'seo_missing',
        'brand_missing',
    ];

    public function testDefaultsInOrder(): void
    {
        $this->assertSame(self::CODES, $this->rules()->codes());
    }

    public function testRunsEveryEnabledRule(): void
    {
        $engine = new RuleEngine($this->rules(), static fn (): array => []);
        $product = P::simple(['sku' => '', 'weight' => ''], ['hasImage' => false]);

        $types = array_map(static fn (Finding $finding): string => $finding->type, $engine->inspect($product));

        $this->assertSame(['weight_missing', 'sku_missing', 'image_missing'], $types);
        $this->assertCount(count(self::CODES), $engine->types());
        $this->assertSame([], $engine->inspect(P::simple()), 'a clean product');
        $this->assertSame([], $engine->inspect(P::variable()), 'a clean variable product');
        $this->assertSame([], $engine->inspect(P::grouped()), 'a clean grouped product');
        $this->assertSame([], $engine->inspect(P::external()), 'a clean external product');
    }

    public function testNoDisabledRulesByDefault(): void
    {
        $this->assertCount(count(self::CODES), (new RuleEngine($this->rules()))->types());
    }

    public function testDisabledRulesDoNotRun(): void
    {
        $engine = new RuleEngine($this->rules(), static fn (): array => ['sku_missing', 'unknown_rule']);

        $this->assertSame([], $engine->inspect(P::simple(['sku' => ''])));
        $this->assertNotContains('sku_missing', $engine->types());
        $this->assertCount(count(self::CODES) - 1, $engine->types());
    }

    public function testResetReadsTheDisabledRulesAgain(): void
    {
        $disabled = [];
        $engine = new RuleEngine($this->rules(), static function () use (&$disabled): array {
            return $disabled;
        });

        $this->assertContains('sku_missing', $engine->types());

        $disabled = ['sku_missing'];
        $this->assertContains('sku_missing', $engine->types(), 'kept for the run in progress');

        $engine->reset();
        $this->assertNotContains('sku_missing', $engine->types(), 'read again for the next run');
    }

    public function testRuleSetIsBuiltOnFirstUseOnly(): void
    {
        $built = 0;
        $set = new RuleSet(
            static function () use (&$built): array {
                ++$built;

                return array_merge(RuleSet::defaults(new Units()), ['not a rule']);
            }
        );

        $this->assertSame(0, $built);
        $set->codes();
        $set->get('sku_missing');
        $this->assertSame(1, $built);
        $this->assertNull($set->get('nope'));
        $this->assertCount(count(self::CODES), $set->all(), 'anything but a rule is skipped');
    }

    public function testDefaultsTakePartialRanges(): void
    {
        $set = new RuleSet(static fn (): array => RuleSet::defaults(new Units(), null, ['weight_kg' => [0.001, 30.0]]));

        $this->assertCount(1, $set->get('weight_suspicious')?->check(P::simple(['weight' => '31'])) ?? []);
        $this->assertCount(1, $set->get('dimensions_suspicious')?->check(P::simple(['length' => '301'])) ?? [], 'default dimension range');
        $this->assertSame([], $set->get('dimensions_suspicious')?->check(P::simple(['length' => '300'])));
    }

    public function testScoreFollowsTheApprovedWeights(): void
    {
        $this->assertSame(100, Severity::score([]));
        $this->assertSame(98, Severity::score([Severity::TIP => 1]));
        $this->assertSame(90, Severity::score([Severity::WARNING => 1]));
        $this->assertSame(60, Severity::score([Severity::ERROR => 1]));
        $this->assertSame(40, Severity::score([Severity::ERROR => 1, Severity::WARNING => 2]));
        $this->assertSame(20, Severity::score([Severity::ERROR => 2]));
        $this->assertSame(0, Severity::score([Severity::ERROR => 3]));
        $this->assertSame(0, Severity::score([Severity::ERROR => 9]), 'never below 0');
    }

    public function testScorerCountsBySeverityAndSkipsUnknownTypes(): void
    {
        $result = (new Scorer($this->rules()))->result(['weight_missing', 'sku_missing', 'category_default', 'gone_rule']);

        $this->assertSame(
            [
                'score' => 48,
                'error_count' => 1,
                'warning_count' => 1,
                'tip_count' => 1,
            ],
            $result
        );
    }

    public function testUnitsConvertToKgAndCm(): void
    {
        $this->assertEqualsWithDelta(0.5, (new Units('g', 'cm'))->toKg(500), 1e-9);
        $this->assertEqualsWithDelta(0.45359237, (new Units('lbs', 'cm'))->toKg(1), 1e-9);
        $this->assertEqualsWithDelta(0.0283495, (new Units('oz', 'cm'))->toKg(1), 1e-6);
        $this->assertEqualsWithDelta(2.54, (new Units('kg', 'in'))->toCm(1), 1e-9);
        $this->assertEqualsWithDelta(10.0, (new Units('kg', 'mm'))->toCm(100), 1e-9);
        $this->assertEqualsWithDelta(91.44, (new Units('kg', 'yd'))->toCm(1), 1e-9);
        $this->assertEqualsWithDelta(150.0, (new Units('kg', 'm'))->toCm(1.5), 1e-9);
        $this->assertEqualsWithDelta(7.0, (new Units('stone', 'furlong'))->toKg(7), 1e-9, 'unknown unit: as typed');
    }

    public function testUnitsConvertBackToTheStoreUnit(): void
    {
        $this->assertEqualsWithDelta(500.0, (new Units('g', 'cm'))->fromKg(0.5), 1e-9);
        $this->assertEqualsWithDelta(1.0, (new Units('lbs', 'cm'))->fromKg(0.45359237), 1e-9);
        $this->assertEqualsWithDelta(1.0, (new Units('kg', 'in'))->fromCm(2.54), 1e-9);
        $this->assertEqualsWithDelta(1000.0, (new Units('kg', 'mm'))->fromCm(100), 1e-9);
        $this->assertEqualsWithDelta(7.0, (new Units('stone', 'furlong'))->fromCm(7), 1e-9, 'unknown unit: as typed');
    }

    private function rules(): RuleSet
    {
        return new RuleSet(static fn (): array => RuleSet::defaults(new Units(), static fn (): int => 1_800_000_000));
    }
}
