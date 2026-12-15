<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Rules\Logistics\DimensionsMissing;
use CompletIn\CatalogRules\Rules\Logistics\DimensionsSuspicious;
use CompletIn\CatalogRules\Rules\Logistics\WeightMissing;
use CompletIn\CatalogRules\Rules\Logistics\WeightSuspicious;
use CompletIn\CatalogRules\Rules\Rule;
use CompletIn\CatalogRules\Rules\Units;
use CompletIn\CatalogRules\Tests\Support\ProductBuilder as P;
use PHPUnit\Framework\TestCase;

/**
 * Valid and invalid cases of weight_missing, dimensions_missing,
 * weight_suspicious and dimensions_suspicious.
 */
final class LogisticsRulesTest extends TestCase
{
    public function testWeightMissing(): void
    {
        $rule = new WeightMissing(new Units());

        foreach (['', '0', '0.000', 'abc'] as $weight) {
            $findings = $rule->check(P::simple(['weight' => $weight]));
            $this->assertCount(1, $findings, "weight '{$weight}'");
            $this->assertEquals(new Finding('weight_missing', '1', 'Product 1', '1', null, null), $findings[0]);
        }

        $this->assertSame([], $rule->check(P::simple(['weight' => '0.2'])));
        $this->assertSame([], $rule->check(P::variation(['weight' => '2.5'])), 'the consumer gives the effective weight');
        $this->assertSame('11', $rule->check(P::variation(['weight' => '']))[0]->variantId, 'neither has a weight');
    }

    public function testDimensionsMissing(): void
    {
        $rule = new DimensionsMissing(new Units('kg', 'cm'));

        $this->assertSame('10 × — × 10 cm', self::detail($rule, P::simple(['width' => ''])));
        $this->assertSame('— × — × — cm', self::detail($rule, P::simple(['length' => '0', 'width' => '', 'height' => '0'])));
        $this->assertSame([], $rule->check(P::simple()));
        $this->assertSame([], $rule->check(P::variation(['height' => '4'])), 'the consumer gives the effective height');
    }

    public function testWeightSuspiciousConvertsTheStoreUnit(): void
    {
        $kg = new WeightSuspicious(new Units('kg', 'cm'));
        $g = new WeightSuspicious(new Units('g', 'cm'));

        $this->assertSame('500 kg', self::detail($kg, P::simple(['weight' => '500'])), 'grams typed in a kg field');
        $this->assertSame([], $g->check(P::simple(['weight' => '500'])), '500 g is plausible');
        $this->assertSame('0.0005 kg', self::detail($kg, P::simple(['weight' => '0.0005'])));
        $this->assertCount(1, (new WeightSuspicious(new Units('lbs', 'in')))->check(P::simple(['weight' => '250'])), '250 lbs is 113 kg');
        $this->assertSame([], $kg->check(P::simple(['weight' => '100'])), 'the limits are included');
        $this->assertSame([], $kg->check(P::simple(['weight' => '0.001'])));
        $this->assertSame([], $kg->check(P::simple(['weight' => ''])), 'a missing weight is weight_missing\'s');
        $this->assertCount(1, (new WeightSuspicious(new Units(), 0.001, 30.0))->check(P::simple(['weight' => '31'])), 'custom range');
    }

    public function testDimensionsSuspiciousConvertsTheStoreUnit(): void
    {
        $cm = new DimensionsSuspicious(new Units('kg', 'cm'));
        $mm = new DimensionsSuspicious(new Units('kg', 'mm'));
        $m = new DimensionsSuspicious(new Units('kg', 'm'));

        $this->assertSame('350 × 10 × 10 cm', self::detail($cm, P::simple(['length' => '350'])));
        $this->assertSame([], $mm->check(P::simple(['length' => '1000'])), '1000 mm is 100 cm');
        $this->assertCount(1, $m->check(P::simple(['length' => '0.0005', 'width' => '0.1', 'height' => '0.1'])), '0.05 cm');
        $this->assertSame([], $cm->check(P::simple(['length' => '', 'width' => '300', 'height' => '0.1'])), 'limits included, missing ones skipped');
    }

    public function testEachShippedVariantIsCheckedOnItsOwn(): void
    {
        $product = P::variable([], [
            P::variant(['id' => '11', 'weight' => '']),
            P::variant(['id' => '12', 'weight' => '1']),
            P::variant(['id' => '13', 'weight' => '', 'ships' => false]),
            P::variant(['id' => '14', 'weight' => '0']),
        ]);

        $ids = array_map(static fn (Finding $f): ?string => $f->variantId, (new WeightMissing(new Units()))->check($product));

        $this->assertSame(['11', '14'], $ids);
    }

    private static function detail(Rule $rule, Product $product): ?string
    {
        $findings = $rule->check($product);

        return $findings[0]->detail ?? 'no finding';
    }
}
