<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules;

use CompletIn\CatalogRules\Finding;
use CompletIn\CatalogRules\Product\Product;

/**
 * Runs every enabled rule on a product. Disabled rules are read once per
 * engine (until reset()), so a run keeps the rules it started with.
 */
final class RuleEngine
{
    /**
     * @var callable(): list<string>
     */
    private $disabled;

    /**
     * @var array<string, Rule>|null
     */
    private ?array $enabled = null;

    /**
     * @param RuleSet       $rules    Known rules.
     * @param callable|null $disabled Returns the disabled rule codes (none by default).
     */
    public function __construct(private RuleSet $rules, ?callable $disabled = null)
    {
        $this->disabled = $disabled ?? static fn (): array => [];
    }

    /**
     * Codes of the enabled rules.
     *
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys($this->enabled());
    }

    /**
     * Findings of every enabled rule, in rule order.
     *
     * @return list<Finding>
     */
    public function inspect(Product $product): array
    {
        $findings = [];

        foreach ($this->enabled() as $rule) {
            array_push($findings, ...$rule->check($product));
        }

        return $findings;
    }

    /**
     * Forgets the enabled rules, so the next call reads the disabled codes again.
     */
    public function reset(): void
    {
        $this->enabled = null;
    }

    /**
     * @return array<string, Rule>
     */
    private function enabled(): array
    {
        $this->enabled ??= $this->rules->enabled(array_map('strval', (array) ($this->disabled)()));

        return $this->enabled;
    }
}
