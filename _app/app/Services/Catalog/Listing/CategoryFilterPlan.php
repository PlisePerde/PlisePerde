<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Models\Category;
use App\Settings\AppearanceSettings;

/**
 * The filter groups a category shows, in order, and whether each starts open (LST-19). A category without its own setup uses
 * the general setup staff keep under Appearance → Listing (`appearance.listing_filters`, spec 096); config/listing.php names the
 * groups that exist and their first order. Unknown and repeated keys are ignored, a hidden row is not drawn.
 */
final readonly class CategoryFilterPlan
{
    public function __construct(private AppearanceSettings $appearance) {}

    /**
     * @return list<array{key: string, open: bool}>
     */
    public function for(Category $category): array
    {
        $known = $this->availableKeys();
        $own = $category->filters()->get(['filter_key', 'is_open_by_default']);

        if ($own->isEmpty()) {
            return $this->defaultPlan();
        }

        return array_values($own
            ->filter(static fn ($row): bool => in_array($row->filter_key, $known, true))
            ->map(static fn ($row): array => ['key' => (string) $row->filter_key, 'open' => (bool) $row->is_open_by_default])
            ->unique('key')
            ->values()
            ->all());
    }

    /**
     * The general setup as the storefront draws it: visible rows only.
     *
     * @return list<array{key: string, open: bool}>
     */
    public function defaultPlan(): array
    {
        return array_values(array_map(
            static fn (array $row): array => ['key' => $row['key'], 'open' => $row['open']],
            array_filter($this->generalSetup(), static fn (array $row): bool => $row['visible']),
        ));
    }

    /**
     * Every row of the general setup, hidden ones included, normalised: known keys once, in the saved order. A setup never saved
     * (or emptied) falls back to the config list.
     *
     * @return list<array{key: string, open: bool, visible: bool}>
     */
    public function generalSetup(): array
    {
        return $this->normalise($this->appearance->listing_filters);
    }

    /**
     * @param  array<mixed>  $rows  a stored or submitted setup
     * @return list<array{key: string, open: bool, visible: bool}>
     */
    public function normalise(array $rows): array
    {
        $known = $this->availableKeys();

        if ($rows === []) {
            $rows = array_map(static fn (array $row): array => $row + ['visible' => true], config()->array('listing.default_filters'));
        }

        $setup = [];

        foreach ($rows as $row) {
            $key = is_array($row) ? (string) ($row['key'] ?? '') : '';

            if (! in_array($key, $known, true) || isset($setup[$key])) {
                continue;
            }

            $setup[$key] = ['key' => $key, 'open' => (bool) ($row['open'] ?? true), 'visible' => (bool) ($row['visible'] ?? true)];
        }

        return array_values($setup);
    }

    /**
     * @return list<string>
     */
    public function availableKeys(): array
    {
        return array_map(strval(...), array_column(config()->array('listing.default_filters'), 'key'));
    }
}
