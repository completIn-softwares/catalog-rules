<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Stock;
use CompletIn\CatalogRules\Rules\Rule;
use CompletIn\CatalogRules\Rules\RuleSet;
use CompletIn\CatalogRules\Rules\Units;
use CompletIn\CatalogRules\Tests\Support\FakeNcmTable;
use CompletIn\CatalogRules\Tests\Support\ProductBuilder as P;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which shapes of product each rule checks: the plugin's rule × product
 * kind tables (approved on 11/12/2026), mapped onto the neutral model and
 * written out here on their own (not read from the rules) so a change in
 * a rule's reach fails.
 *
 * Kinds: simple (standard, one variant), variable (the product level of a
 * standard product with variants), variation (one variant of it), grouped
 * (no variants) and external (one variant).
 */
final class RuleMatrixTest extends TestCase
{
    private const S = 'simple';
    private const V = 'variable';
    private const VA = 'variation';
    private const G = 'grouped';
    private const E = 'external';

    private const KINDS = [self::S, self::V, self::VA, self::G, self::E];

    private const MATRIX = [
        'ncm_missing' => [self::S, self::VA],
        'ncm_format' => [self::S, self::VA],
        'ncm_unknown' => [self::S, self::VA],
        'gtin_length' => self::KINDS,
        'gtin_checksum' => self::KINDS,
        'gtin_internal_prefix' => self::KINDS,
        'gtin_missing' => [self::S, self::VA, self::E],
        'weight_missing' => [self::S, self::VA],
        'dimensions_missing' => [self::S, self::VA],
        'weight_suspicious' => [self::S, self::VA],
        'dimensions_suspicious' => [self::S, self::VA],
        'price_missing' => [self::S, self::VA, self::E],
        'sale_expired' => [self::S, self::VA, self::E],
        'sku_missing' => [self::S, self::V, self::VA, self::E],
        'image_missing' => [self::S, self::V, self::G, self::E],
        'category_default' => [self::S, self::V, self::G, self::E],
        'stock_negative' => [self::S, self::V, self::VA],
        'description_missing' => [self::S, self::V, self::G, self::E],
        'seo_missing' => [self::S, self::V, self::G, self::E],
        'brand_missing' => [self::S, self::V, self::G, self::E],
    ];

    /**
     * Fields only a product has.
     */
    private const PRODUCT_FIELDS = ['hasImage', 'categoryIds', 'description', 'seoTitle', 'seoDescription', 'brand'];

    /**
     * Fields a product and a variant both have: at the product level on
     * the variable and grouped kinds, on the variant otherwise.
     */
    private const SHARED_FIELDS = ['sku', 'gtin', 'stock'];

    public function testMatrixListsEveryRule(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(self::MATRIX), array_keys(self::rules()));
    }

    /**
     * Each rule × kind pair.
     *
     * @return array<string, array{string, string, bool}>
     */
    public static function pairs(): array
    {
        $pairs = [];

        foreach (self::MATRIX as $code => $kinds) {
            foreach (self::KINDS as $kind) {
                $pairs["{$code} on {$kind}"] = [$code, $kind, in_array($kind, $kinds, true)];
            }
        }

        return $pairs;
    }

    #[DataProvider('pairs')]
    public function testRuleChecksOnlyItsApprovedKinds(string $code, string $kind, bool $checked): void
    {
        $fields = self::broken($code);
        $product = self::product($kind, $fields);
        $findings = self::rules()[$code]->check($product);

        $this->assertSame($checked, [] !== $findings);

        if ($checked) {
            $productLevel = in_array($kind, [self::V, self::G], true)
                || [] !== array_intersect(array_keys($fields), self::PRODUCT_FIELDS);

            $this->assertCount(1, $findings);
            $this->assertSame($code, $findings[0]->type);
            $this->assertSame($product->id, $findings[0]->productId);
            $this->assertSame($productLevel ? null : $product->variants[0]->id, $findings[0]->variantId);
        }
    }

    public function testLogisticsAndFiscalRulesSkipVariantsThatDoNotShip(): void
    {
        foreach (['weight_missing', 'dimensions_missing', 'weight_suspicious', 'dimensions_suspicious', 'ncm_missing', 'ncm_format', 'ncm_unknown'] as $code) {
            $fields = self::broken($code) + ['ships' => false];

            $this->assertSame([], self::rules()[$code]->check(self::product(self::S, $fields)), "{$code} on a simple product");
            $this->assertSame([], self::rules()[$code]->check(self::product(self::VA, $fields)), "{$code} on a variation");
        }
    }

    /**
     * Fields that break a rule.
     *
     * @return array<string, mixed>
     */
    private static function broken(string $code): array
    {
        return match ($code) {
            'ncm_missing' => ['ncm' => ''],
            'ncm_format' => ['ncm' => '6109'],
            'ncm_unknown' => ['ncm' => '99999999'],
            'gtin_length' => ['gtin' => '978-85-333-0227-3'],
            'gtin_checksum' => ['gtin' => '4006381333932'],
            'gtin_internal_prefix' => ['gtin' => '2001234000000'],
            'gtin_missing' => ['gtin' => ''],
            'weight_missing' => ['weight' => ''],
            'dimensions_missing' => ['height' => ''],
            'weight_suspicious' => ['weight' => '500'],
            'dimensions_suspicious' => ['length' => '500'],
            'price_missing' => ['price' => ''],
            'sale_expired' => ['salePrice' => '8', 'price' => '8', 'saleEndsAt' => 1_700_000_000],
            'sku_missing' => ['sku' => ''],
            'image_missing' => ['hasImage' => false],
            'category_default' => ['categoryIds' => []],
            'stock_negative' => ['stock' => new Stock(-2)],
            'description_missing' => ['description' => '<p>&nbsp;</p>'],
            'seo_missing' => ['seoTitle' => ''],
            'brand_missing' => ['brand' => ''],
        };
    }

    /**
     * A product of a kind with some fields broken where that kind keeps them.
     *
     * @param array<string, mixed> $fields Broken fields.
     */
    private static function product(string $kind, array $fields): Product
    {
        $productOnly = array_intersect_key($fields, array_flip(self::PRODUCT_FIELDS));
        $shared = array_intersect_key($fields, array_flip(self::SHARED_FIELDS));
        $variant = array_diff_key($fields, $productOnly);

        return match ($kind) {
            self::S => P::simple($variant, $productOnly),
            self::V => P::variable($productOnly + $shared),
            self::VA => P::variation($variant),
            self::G => P::grouped($productOnly + $shared),
            self::E => P::external($variant, $productOnly),
        };
    }

    /**
     * Built-in rules by code, in kg/cm, at a fixed time.
     *
     * @return array<string, Rule>
     */
    private static function rules(): array
    {
        return (new RuleSet(static fn (): array => array_merge(
            RuleSet::defaults(new Units('kg', 'cm'), static fn (): int => 1_800_000_000, [], new FakeNcmTable()),
            RuleSet::content(),
        )))->all();
    }
}
