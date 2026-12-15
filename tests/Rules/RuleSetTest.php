<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Rules;

use CompletIn\CatalogRules\Rules\Rule;
use CompletIn\CatalogRules\Rules\RuleSet;
use CompletIn\CatalogRules\Rules\Units;
use PHPUnit\Framework\TestCase;

final class RuleSetTest extends TestCase
{
    public function testContentRulesAreAnOptInSet(): void
    {
        $codes = array_map(static fn (Rule $rule): string => $rule->code(), RuleSet::content());

        self::assertSame(['description_missing', 'seo_missing', 'brand_missing'], $codes);
    }
}
