<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Models\Category;

/**
 * The filter groups a category shows, in order, and whether each starts open (LST-19). A category without its own setup uses
 * the default set from config/listing.php; unknown keys are ignored.
 */
final readonly class CategoryFilterPlan
{
    /**
     * @return list<array{key: string, open: bool}>
     */
    public function for(Category $category): array
    {
        $known = $this->availableKeys();
        $own = $category->filters()->get(['filter_key', 'is_open_by_default']);

        if ($own->isEmpty()) {
            return array_values(array_map(static fn (array $row): array => ['key' => (string) $row['key'], 'open' => (bool) $row['open']], config()->array('listing.default_filters')));
        }

        return array_values($own
            ->filter(static fn ($row): bool => in_array($row->filter_key, $known, true))
            ->map(static fn ($row): array => ['key' => (string) $row->filter_key, 'open' => (bool) $row->is_open_by_default])
            ->values()
            ->all());
    }

    /**
     * @return list<string>
     */
    public function availableKeys(): array
    {
        return array_map(strval(...), array_column(config()->array('listing.default_filters'), 'key'));
    }
}
