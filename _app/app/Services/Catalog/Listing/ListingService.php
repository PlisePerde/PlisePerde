<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Models\Category;
use App\Settings\AppearanceSettings;

/**
 * One call from "category + state" to everything the listing shows. Livewire, the resolver and tests all use it (SOLID: the
 * component only holds state).
 */
final readonly class ListingService
{
    public function __construct(private ListingCatalog $catalog, private ListingQuery $query, private AppearanceSettings $appearance) {}

    /**
     * @param  int  $firstPage  first page shown ("load more" keeps earlier pages on screen); the state's page is the last one
     * @return array{items: list<ListingItem>, total: int, last_page: int, per_page: int, facets: array<string, list<array{value: string, label: string, hex: string|null, selected: bool, count: int, disabled: bool, group_id?: int, group_label?: string, quick?: bool}>>, price_bounds: array{min: int|null, max: int|null}}
     */
    public function result(Category $category, string $locale, ListingState $state, ?int $firstPage = null): array
    {
        $snapshot = $this->catalog->snapshot($category, $locale);
        $matching = $this->query->run($snapshot, $state);
        $perPage = max(1, $this->appearance->products_per_page);
        $start = max(1, $firstPage ?? $state->page);

        return [
            'items' => array_slice($matching, ($start - 1) * $perPage, ($state->page - $start + 1) * $perPage),
            'total' => count($matching),
            'last_page' => max(1, (int) ceil(count($matching) / $perPage)),
            'per_page' => $perPage,
            'facets' => $this->facets($snapshot, $state),
            'price_bounds' => $this->query->priceBounds($snapshot, $state),
        ];
    }

    /**
     * Facet groups with counts; a group whose values all count 0 and none is selected is left out (listing-filters.md §2).
     *
     * @return array<string, list<array{value: string, label: string, hex: string|null, selected: bool, count: int, disabled: bool, group_id?: int, group_label?: string, quick?: bool}>>
     */
    private function facets(ListingSnapshot $snapshot, ListingState $state): array
    {
        $groups = [];

        foreach (array_keys($snapshot->facets) as $facet) {
            $counts = $this->query->counts($snapshot, $state, $facet);
            $values = [];

            foreach ($snapshot->facets[$facet] as $value) {
                $selected = in_array($value['value'], $state->selected($facet), true);
                $count = $counts[$value['value']] ?? 0;
                $values[] = ['value' => $value['value'], 'label' => $value['label'], 'hex' => $value['hex'], 'selected' => $selected, 'count' => $count, 'disabled' => $count === 0 && ! $selected]
                    + array_intersect_key($value, ['group_id' => true, 'group_label' => true, 'quick' => true]);
            }

            if (array_filter($values, static fn (array $value): bool => $value['count'] > 0 || $value['selected']) !== []) {
                $groups[$facet] = $values;
            }
        }

        return $groups;
    }
}
