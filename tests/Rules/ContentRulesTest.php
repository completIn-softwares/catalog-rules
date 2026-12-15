<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Rules\Catalog\BrandMissing;
use CompletIn\CatalogRules\Rules\Catalog\DescriptionMissing;
use CompletIn\CatalogRules\Rules\Catalog\SeoMissing;
use CompletIn\CatalogRules\Rules\Category;
use CompletIn\CatalogRules\Rules\Rule;
use CompletIn\CatalogRules\Rules\Severity;
use CompletIn\CatalogRules\Tests\Support\ProductBuilder as P;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Valid and invalid cases of description_missing, seo_missing and
 * brand_missing.
 */
final class ContentRulesTest extends TestCase
{
    /**
     * Descriptions with no text in them.
     *
     * @return array<string, array{string}>
     */
    public static function emptyDescriptions(): array
    {
        return [
            'empty' => [''],
            'spaces and new lines' => [" \n\t "],
            'empty paragraph' => ['<p></p>'],
            'paragraph with a space' => ['<p> </p>'],
            'line breaks only' => ["<p><br></p>\n<br />"],
            'entity nbsp' => ['&nbsp;'],
            'entity nbsp in tags' => ['<div><p>&nbsp; &nbsp;</p></div>'],
            'numeric nbsp' => ['&#160;&#xA0;'],
            'literal nbsp' => ["\u{00A0}"],
            'literal nbsp in tags' => ["<p>\u{00A0} </p>"],
            'comment only' => ['<!-- draft -->'],
        ];
    }

    #[DataProvider('emptyDescriptions')]
    public function testDescriptionMissing(string $description): void
    {
        $findings = (new DescriptionMissing())->check(P::simple([], ['description' => $description]));

        $this->assertEquals([new Finding('description_missing', '1', 'Product 1')], $findings);
    }

    public function testDescriptionWithText(): void
    {
        $rule = new DescriptionMissing();

        $this->assertSame([], $rule->check(P::simple([], ['description' => 'Cotton T-shirt'])));
        $this->assertSame([], $rule->check(P::simple([], ['description' => '<p>&nbsp;Cotton&nbsp;</p>'])));
        $this->assertSame([], $rule->check(P::simple([], ['description' => '<img src="a.jpg"> 0'])), 'a "0" is text');
        $this->assertSame([], $rule->check(P::simple([], ['description' => '&lt;p&gt;'])), 'escaped markup is text');
        $this->assertSame([], $rule->check(P::simple([], ['description' => null])), 'the platform has no description');
    }

    public function testDescriptionMissingIsReportedOncePerProduct(): void
    {
        $rule = new DescriptionMissing();

        $this->assertSame([null], self::variantIds($rule->check(P::variable(['description' => '']))));
        $this->assertCount(1, $rule->check(P::grouped(['description' => ''])));
        $this->assertCount(1, $rule->check(P::external([], ['description' => ''])));
    }

    public function testSeoMissingListsWhatIsMissing(): void
    {
        $rule = new SeoMissing();

        $this->assertSame('title', self::detail($rule->check(P::simple([], ['seoTitle' => '']))));
        $this->assertSame('description', self::detail($rule->check(P::simple([], ['seoDescription' => ' ']))));
        $this->assertSame('title,description', self::detail($rule->check(P::simple([], ['seoTitle' => "\n", 'seoDescription' => '']))));
        $this->assertSame([], $rule->check(P::simple()));
    }

    public function testSeoMissingSkipsFieldsThePlatformDoesNotHave(): void
    {
        $rule = new SeoMissing();

        $this->assertSame([], $rule->check(P::simple([], ['seoTitle' => null, 'seoDescription' => null])));
        $this->assertSame('description', self::detail($rule->check(P::simple([], ['seoTitle' => null, 'seoDescription' => '']))));
        $this->assertSame('title', self::detail($rule->check(P::simple([], ['seoTitle' => '', 'seoDescription' => null]))));
        $this->assertSame([], $rule->check(P::simple([], ['seoTitle' => null, 'seoDescription' => 'Text'])));
    }

    public function testSeoMissingIsReportedOncePerProduct(): void
    {
        $findings = (new SeoMissing())->check(P::variable(['seoTitle' => '', 'seoDescription' => '']));

        $this->assertCount(1, $findings);
        $this->assertNull($findings[0]->variantId);
        $this->assertCount(1, (new SeoMissing())->check(P::grouped(['seoTitle' => ''])));
    }

    public function testBrandMissing(): void
    {
        $rule = new BrandMissing();

        $this->assertEquals([new Finding('brand_missing', '1', 'Product 1')], $rule->check(P::simple([], ['brand' => ''])));
        $this->assertCount(1, $rule->check(P::simple([], ['brand' => "  \t"])));
        $this->assertSame([], $rule->check(P::simple([], ['brand' => 'CompletIn'])));
        $this->assertSame([], $rule->check(P::simple([], ['brand' => null])), 'the platform has no brand');
        $this->assertSame([null], self::variantIds($rule->check(P::variable(['brand' => '']))));
        $this->assertCount(1, $rule->check(P::grouped(['brand' => ''])));
    }

    public function testSeveritiesAndCategory(): void
    {
        $expected = [
            'description_missing' => Severity::WARNING,
            'seo_missing' => Severity::TIP,
            'brand_missing' => Severity::TIP,
        ];

        foreach ([new DescriptionMissing(), new SeoMissing(), new BrandMissing()] as $rule) {
            $this->assertInstanceOf(Rule::class, $rule);
            $this->assertSame($expected[$rule->code()], $rule->severity(), $rule->code());
            $this->assertSame(Category::CATALOG, $rule->category(), $rule->code());
        }
    }

    /**
     * @param list<Finding> $findings
     */
    private static function detail(array $findings): ?string
    {
        return 1 === count($findings) ? $findings[0]->detail : 'expected one finding, got ' . count($findings);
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
