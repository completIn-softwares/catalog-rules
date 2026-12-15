<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules;

/**
 * Turns the types of one product's actionable findings into its score and
 * counts per severity. Types of unknown rules count for nothing.
 */
final class Scorer
{
    public function __construct(private RuleSet $rules)
    {
    }

    /**
     * Score and counts.
     *
     * @param list<string> $types Types (rule codes) of the product's actionable findings.
     * @return array{score: int, error_count: int, warning_count: int, tip_count: int}
     */
    public function result(array $types): array
    {
        $counts = array_fill_keys(Severity::ALL, 0);

        foreach ($types as $type) {
            $severity = $this->rules->get((string) $type)?->severity();

            if (null !== $severity && isset($counts[$severity])) {
                ++$counts[$severity];
            }
        }

        return [
            'score' => Severity::score($counts),
            'error_count' => $counts[Severity::ERROR],
            'warning_count' => $counts[Severity::WARNING],
            'tip_count' => $counts[Severity::TIP],
        ];
    }
}
