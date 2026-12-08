<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Concerns;

use Filament\Support\Components\Attributes\Unexposed;

/**
 * A chart whose every value is zero has nothing to say, and Chart.js would draw it on an axis running below zero (-1 to 1). It shows
 * Filament's empty state instead; every drawn value axis starts at zero (counts and turnover are never negative).
 */
trait HandlesBlankChart
{
    #[Unexposed]
    public function isEmpty(): bool
    {
        $datasets = $this->getCachedData()['datasets'] ?? [];

        foreach (is_array($datasets) ? $datasets : [] as $dataset) {
            foreach (is_array($dataset) && is_array($dataset['data'] ?? null) ? $dataset['data'] : [] as $value) {
                if ($value !== 0 && $value !== null) {
                    return false;
                }
            }
        }

        return true;
    }
}
