<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Rules;

/**
 * Error: will cause a problem. Warning: likely a problem. Tip: improvement.
 * A product starts at 100 and loses the weight of each actionable finding.
 */
final class Severity
{
    public const ERROR = 'error';
    public const WARNING = 'warning';
    public const TIP = 'tip';

    public const ALL = [self::ERROR, self::WARNING, self::TIP];

    /**
     * Points one finding of each severity takes from the score.
     */
    public const WEIGHTS = [
        self::ERROR => 40,
        self::WARNING => 10,
        self::TIP => 2,
    ];

    public const MAX_SCORE = 100;

    /**
     * Score from counts per severity, between 0 and 100.
     *
     * @param array<string, int> $counts Findings per severity.
     */
    public static function score(array $counts): int
    {
        $penalty = 0;

        foreach (self::WEIGHTS as $severity => $weight) {
            $penalty += $weight * (int) ($counts[$severity] ?? 0);
        }

        return max(0, self::MAX_SCORE - $penalty);
    }
}
