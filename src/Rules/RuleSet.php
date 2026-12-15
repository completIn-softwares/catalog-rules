<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules;

use CompletIn\CatalogRules\Ncm\NcmLookup;
use CompletIn\CatalogRules\Rules\Catalog\BrandMissing;
use CompletIn\CatalogRules\Rules\Catalog\CategoryDefault;
use CompletIn\CatalogRules\Rules\Catalog\DescriptionMissing;
use CompletIn\CatalogRules\Rules\Catalog\ImageMissing;
use CompletIn\CatalogRules\Rules\Catalog\PriceMissing;
use CompletIn\CatalogRules\Rules\Catalog\SaleExpired;
use CompletIn\CatalogRules\Rules\Catalog\SeoMissing;
use CompletIn\CatalogRules\Rules\Catalog\SkuMissing;
use CompletIn\CatalogRules\Rules\Catalog\StockNegative;
use CompletIn\CatalogRules\Rules\Fiscal\Ncm;
use CompletIn\CatalogRules\Rules\Fiscal\NcmFormat;
use CompletIn\CatalogRules\Rules\Fiscal\NcmMissing;
use CompletIn\CatalogRules\Rules\Fiscal\NcmUnknown;
use CompletIn\CatalogRules\Rules\Gtin\GtinChecksum;
use CompletIn\CatalogRules\Rules\Gtin\GtinInternalPrefix;
use CompletIn\CatalogRules\Rules\Gtin\GtinLength;
use CompletIn\CatalogRules\Rules\Gtin\GtinMissing;
use CompletIn\CatalogRules\Rules\Logistics\DimensionsMissing;
use CompletIn\CatalogRules\Rules\Logistics\DimensionsSuspicious;
use CompletIn\CatalogRules\Rules\Logistics\WeightMissing;
use CompletIn\CatalogRules\Rules\Logistics\WeightSuspicious;

/**
 * Registry of rules by code, built on first use, so whatever the factory
 * reads (store settings, extensions) is read only when a rule is needed.
 */
final class RuleSet
{
    /**
     * @var callable(): iterable<mixed>
     */
    private $factory;

    /**
     * @var array<string, Rule>|null
     */
    private ?array $rules = null;

    /**
     * @param callable $factory Builds the rules (returns a list of Rule; anything else is skipped).
     */
    public function __construct(callable $factory)
    {
        $this->factory = $factory;
    }

    /**
     * The rules of the WooCommerce plugin: what every consumer starts from.
     *
     * @param Units                     $units    Store units.
     * @param callable|null             $clock    Returns the current Unix time (time() by default).
     * @param array<string, list<float>> $ranges  weight_kg and dimension_cm, each as [min, max];
     *                                            missing values take the defaults.
     * @param NcmLookup|null            $ncm      NCM table; without one no code is unknown.
     * @param \DateTimeZone|null        $timeZone Time zone of dates in details (UTC by default).
     * @return list<Rule>
     */
    public static function defaults(
        Units $units,
        ?callable $clock = null,
        array $ranges = [],
        ?NcmLookup $ncm = null,
        ?\DateTimeZone $timeZone = null,
    ): array {
        $weight = array_map('floatval', (array) ($ranges['weight_kg'] ?? []))
            + [WeightSuspicious::MIN_KG, WeightSuspicious::MAX_KG];
        $dimension = array_map('floatval', (array) ($ranges['dimension_cm'] ?? []))
            + [DimensionsSuspicious::MIN_CM, DimensionsSuspicious::MAX_CM];

        $validation = new Ncm($ncm ?? self::noNcmTable(), $clock);

        return [
            new NcmMissing($validation),
            new NcmFormat($validation),
            new NcmUnknown($validation),
            new GtinLength(),
            new GtinChecksum(),
            new GtinInternalPrefix(),
            new GtinMissing(),
            new WeightMissing($units),
            new DimensionsMissing($units),
            new WeightSuspicious($units, $weight[0], $weight[1]),
            new DimensionsSuspicious($units, $dimension[0], $dimension[1]),
            new SkuMissing(),
            new PriceMissing(),
            new SaleExpired($clock, $timeZone),
            new ImageMissing(),
            new CategoryDefault(),
            new StockNegative(),
        ];
    }

    /**
     * Content rules (description, SEO, brand), opt-in: add them to defaults()
     * on platforms that have those fields. Adding them to a running store
     * changes its scores, so a consumer turns them on deliberately.
     *
     * @return list<Rule>
     */
    public static function content(): array
    {
        return [
            new DescriptionMissing(),
            new SeoMissing(),
            new BrandMissing(),
        ];
    }

    /**
     * Every rule, by code.
     *
     * @return array<string, Rule>
     */
    public function all(): array
    {
        if (null === $this->rules) {
            $this->rules = [];

            foreach (($this->factory)() as $rule) {
                if ($rule instanceof Rule) {
                    $this->rules[$rule->code()] = $rule;
                }
            }
        }

        return $this->rules;
    }

    /**
     * Every code.
     *
     * @return list<string>
     */
    public function codes(): array
    {
        return array_keys($this->all());
    }

    /**
     * A rule by code, or null when unknown.
     */
    public function get(string $code): ?Rule
    {
        return $this->all()[$code] ?? null;
    }

    /**
     * Rules not in a list of disabled codes.
     *
     * @param list<string> $disabled Disabled codes.
     * @return array<string, Rule>
     */
    public function enabled(array $disabled): array
    {
        return array_diff_key($this->all(), array_flip($disabled));
    }

    /**
     * An NCM table that is never loaded.
     */
    private static function noNcmTable(): NcmLookup
    {
        return new class () implements NcmLookup {
            /**
             * {@inheritDoc}
             */
            public function loaded(): bool
            {
                return false;
            }

            /**
             * {@inheritDoc}
             */
            public function current(string $code, string $date): bool
            {
                return false;
            }
        };
    }
}
