<?php

declare(strict_types=1);

namespace CompletIn\CatalogRules\Tests\Support;

use CompletIn\CatalogRules\Ncm\NcmLookup;

/**
 * A loaded table with a few codes, or one that is not loaded.
 */
final class FakeNcmTable implements NcmLookup
{
    /**
     * @param array<string, array{0: string, 1: ?string}> $codes  Start and end by code.
     * @param bool                                         $loaded Whether a load finished.
     */
    public function __construct(
        private array $codes = ['61091000' => ['2022-04-01', null]],
        private bool $loaded = true,
    ) {
    }

    public function loaded(): bool
    {
        return $this->loaded;
    }

    public function current(string $code, string $date): bool
    {
        if (!isset($this->codes[$code])) {
            return false;
        }

        return $this->codes[$code][0] <= $date && (null === $this->codes[$code][1] || $this->codes[$code][1] >= $date);
    }
}
