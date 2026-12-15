<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Stock;
use CompletIn\CatalogRules\Rules\Catalog\CategoryDefault;
use CompletIn\CatalogRules\Rules\Catalog\ImageMissing;
use CompletIn\CatalogRules\Rules\Catalog\PriceMissing;
use CompletIn\CatalogRules\Rules\Catalog\SaleExpired;
use CompletIn\CatalogRules\Rules\Catalog\SkuMissing;
use CompletIn\CatalogRules\Rules\Catalog\StockNegative;
use CompletIn\CatalogRules\Rules\RuleSet;
use CompletIn\CatalogRules\Rules\Units;
use CompletIn\CatalogRules\Tests\Support\ProductBuilder as P;
use PHPUnit\Framework\TestCase;

/**
 * Valid and invalid cases of sku_missing, price_missing, sale_expired,
 * image_missing, category_default and stock_negative.
 */
final class CatalogRulesTest extends TestCase
{
    private const NOW = 1_800_000_000;
    private const DAY = 86_400;

    public function testSkuMissing(): void
    {
        $rule = new SkuMissing();

        $this->assertSame(['1'], self::variantIds($rule->check(P::simple(['sku' => '']))));
        $this->assertCount(1, $rule->check(P::simple(['sku' => '  '])));
        $this->assertSame([], $rule->check(P::simple(['sku' => 'ABC-1'])));
        $this->assertSame(['11'], self::variantIds($rule->check(P::variation(['sku' => ''], ['sku' => 'PARENT']))), 'a variation showing the parent SKU counts as missing');
        $this->assertSame([], $rule->check(P::variation(['sku' => 'V-S'])));
        $this->assertSame([null], self::variantIds($rule->check(P::variable(['sku' => ' ']))), 'the variable parent\'s own SKU');
        $this->assertSame([], $rule->check(P::grouped(['sku' => ''])), 'not on a grouped product');
    }

    public function testPriceMissing(): void
    {
        $rule = new PriceMissing();

        foreach (['', '0', '0.00', null] as $price) {
            $this->assertCount(1, $rule->check(P::simple(['price' => $price])), 'price ' . var_export($price, true));
        }

        $this->assertSame([], $rule->check(P::simple(['price' => '9.90'])));
        $this->assertSame(['11'], self::variantIds($rule->check(P::variation(['price' => '']))), 'a variation without a price');
        $this->assertSame([], $rule->check(P::variable()), 'the variations carry the prices');
    }

    public function testSaleExpiredWaitsForTheDailySafetyNet(): void
    {
        $rule = new SaleExpired(static fn (): int => self::NOW);
        $sale = ['salePrice' => '8', 'price' => '8'];

        $expired = $rule->check(P::simple($sale + ['saleEndsAt' => self::NOW - 2 * self::DAY]));
        $this->assertSame(gmdate('Y-m-d', self::NOW - 2 * self::DAY), $expired[0]->detail);

        $this->assertSame([], $rule->check(P::simple($sale + ['saleEndsAt' => self::NOW - 3600])), 'within the grace period');
        $this->assertCount(1, $rule->check(P::simple($sale + ['saleEndsAt' => self::NOW - SaleExpired::GRACE - 1])));
        $this->assertSame([], $rule->check(P::simple(['price' => '10', 'saleEndsAt' => self::NOW - 2 * self::DAY] + $sale)), 'price back to regular');
        $this->assertSame([], $rule->check(P::simple($sale)), 'no end date');
        $this->assertSame([], $rule->check(P::simple(['saleEndsAt' => self::NOW - 2 * self::DAY])), 'no sale price');
        $this->assertSame([], $rule->check(P::simple(['salePrice' => '', 'price' => '8', 'saleEndsAt' => self::NOW - 2 * self::DAY])), 'empty sale price');
        $this->assertSame(['11'], self::variantIds($rule->check(P::variation($sale + ['saleEndsAt' => self::NOW - 2 * self::DAY]))));
    }

    public function testSaleExpiredDateIsInTheGivenTimeZone(): void
    {
        $endsAt = 1_796_950_800; // 2026-12-11 01:00 UTC, 2026-12-10 22:00 in São Paulo.
        $product = P::simple(['salePrice' => '8', 'price' => '8', 'saleEndsAt' => $endsAt]);
        $clock = static fn (): int => self::NOW;
        $saoPaulo = new \DateTimeZone('America/Sao_Paulo');

        $this->assertSame('2026-12-11', (new SaleExpired($clock))->check($product)[0]->detail, 'UTC by default');
        $this->assertSame('2026-12-10', (new SaleExpired($clock, $saoPaulo))->check($product)[0]->detail);

        $rules = (new RuleSet(static fn (): array => RuleSet::defaults(new Units(), $clock, timeZone: $saoPaulo)))->get('sale_expired');
        $this->assertSame('2026-12-10', $rules?->check($product)[0]->detail, 'passed on by the defaults');
    }

    public function testImageMissing(): void
    {
        $rule = new ImageMissing();

        $this->assertEquals([new Finding('image_missing', '1', 'Product 1')], $rule->check(P::simple([], ['hasImage' => false])));
        $this->assertSame([], $rule->check(P::simple()));
        $this->assertSame([null], self::variantIds($rule->check(P::variable(['hasImage' => false]))), 'once, on the product');
        $this->assertCount(1, $rule->check(P::grouped(['hasImage' => false])));
    }

    public function testCategoryDefault(): void
    {
        $rule = new CategoryDefault();

        $this->assertCount(1, $rule->check(P::simple([], ['categoryIds' => []])), 'none, or only the default one (stripped by the consumer)');
        $this->assertSame([], $rule->check(P::simple([], ['categoryIds' => ['7']])));
        $this->assertSame([null], self::variantIds($rule->check(P::variable(['categoryIds' => []]))), 'once, on the product');
    }

    public function testStockNegative(): void
    {
        $rule = new StockNegative();

        $this->assertSame('-3', $rule->check(P::simple(['stock' => new Stock(-3)]))[0]->detail);
        $this->assertSame('-2.5', $rule->check(P::simple(['stock' => new Stock(-2.5)]))[0]->detail);
        $this->assertSame([], $rule->check(P::simple(['stock' => new Stock(0)])));
        $this->assertSame([], $rule->check(P::simple(['stock' => null])), 'stock not managed');
        $this->assertSame(['11'], self::variantIds($rule->check(P::variation(['stock' => new Stock(-2)]))), 'own stock');
        $this->assertSame(
            [null],
            self::variantIds($rule->check(P::variation(['stock' => null], ['stock' => new Stock(-2)]))),
            'the parent manages the stock: left to the parent'
        );
        $this->assertSame([null, '11'], self::variantIds($rule->check(P::variation(['stock' => new Stock(-1)], ['stock' => new Stock(-2)]))));
    }

    /**
     * @param list<Finding> $findings
     * @return list<?string>
     */
    private static function variantIds(array $findings): array
    {
        return array_map(static fn (Finding $finding): ?string => $finding->variantId, $findings);
    }
}
