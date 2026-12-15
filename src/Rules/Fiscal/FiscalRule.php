<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Fiscal;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\BaseRule;
use CompletIn\CatalogRules\Rules\Category;

/**
 * A fiscal rule reports one Ncm verdict on what the store ships: the
 * shipped variants of standard products (effective NCM). Without an NCM
 * source (variant ncm null) nothing runs. The detail is the stored value.
 */
abstract class FiscalRule extends BaseRule
{
    /**
     * @param Ncm $ncm Shared NCM validation.
     */
    public function __construct(protected Ncm $ncm)
    {
    }

    /**
     * The Ncm verdict this rule reports.
     */
    abstract protected function verdict(): string;

    /**
     * {@inheritDoc}
     */
    public function category(): string
    {
        return Category::FISCAL;
    }

    /**
     * {@inheritDoc}
     */
    protected function checkVariant(Product $product, Variant $variant): ?Finding
    {
        $ncm = $variant->ncm;

        if (null === $ncm || !self::isStandard($product) || !$variant->ships || $this->ncm->classify($ncm) !== $this->verdict()) {
            return null;
        }

        return $this->finding($product, $variant, Ncm::MISSING === $this->verdict() ? null : trim($ncm));
    }
}
