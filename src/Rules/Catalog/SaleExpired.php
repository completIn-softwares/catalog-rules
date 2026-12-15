<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules\Catalog;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;
use CompletIn\CatalogRules\Product\Variant;
use CompletIn\CatalogRules\Rules\Severity;

/**
 * Sale price still in effect after the sale's end date: a sign of stuck
 * scheduled tasks. A platform may end sales with a daily safety net, so a
 * sale counts as expired only after GRACE. The detail is the end date
 * (Y-m-d) in the given time zone.
 */
final class SaleExpired extends CatalogRule
{
    public const CODE = 'sale_expired';

    /**
     * One day (the safety net's interval) plus a margin, in seconds.
     */
    public const GRACE = 25 * 3600;

    /**
     * @var callable(): int
     */
    private $clock;

    private \DateTimeZone $timeZone;

    /**
     * @param callable|null      $clock    Returns the current Unix time (time() by default).
     * @param \DateTimeZone|null $timeZone Time zone of the detail date (UTC by default).
     */
    public function __construct(?callable $clock = null, ?\DateTimeZone $timeZone = null)
    {
        $this->clock = $clock ?? 'time';
        $this->timeZone = $timeZone ?? new \DateTimeZone('UTC');
    }

    /**
     * {@inheritDoc}
     */
    public function code(): string
    {
        return self::CODE;
    }

    /**
     * {@inheritDoc}
     */
    public function severity(): string
    {
        return Severity::WARNING;
    }

    /**
     * {@inheritDoc}
     */
    protected function checkVariant(Product $product, Variant $variant): ?Finding
    {
        $sale = self::number($variant->salePrice);
        $price = self::number($variant->price);
        $endsAt = $variant->saleEndsAt;

        if (null === $sale || null === $price || null === $endsAt) {
            return null;
        }

        if ($endsAt > (int) ($this->clock)() - self::GRACE || abs($price - $sale) > 0.00001) {
            return null;
        }

        $date = (new \DateTimeImmutable('@' . $endsAt))->setTimezone($this->timeZone)->format('Y-m-d');

        return $this->finding($product, $variant, $date);
    }
}
