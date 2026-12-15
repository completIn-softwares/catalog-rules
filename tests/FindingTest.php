<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests;

use CompletIn\CatalogRules\Finding;
use PHPUnit\Framework\TestCase;

final class FindingTest extends TestCase
{
    public function testIdentityIsTypeProductAndVariant(): void
    {
        $this->assertSame('sku_missing|10|11', (new Finding('sku_missing', '10', 'Product 10', '11', 'S'))->identity());
        $this->assertSame('sku_missing|10|', (new Finding('sku_missing', '10', 'Product 10'))->identity(), 'product-level');
    }

    public function testDetailIsOptional(): void
    {
        $finding = new Finding('weight_suspicious', '1', 'Product 1', '1', null, '500 kg');

        $this->assertSame('500 kg', $finding->detail);
        $this->assertNull((new Finding('weight_missing', '1', 'Product 1'))->detail);
    }
}
