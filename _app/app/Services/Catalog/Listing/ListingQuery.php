<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

/**
 * Filters, sorts and counts a snapshot in memory. Groups combine with AND, values inside a group with OR (LST-02);
 * a value's count leaves its own group out (LST-03); ties sort by product id (LST-13).
 */
final readonly class ListingQuery
{
    /**
     * @return list<ListingItem> matching items in the requested order
     */
    public function run(ListingSnapshot $snapshot, ListingState $state): array
    {
        $items = array_values(array_filter($snapshot->items, fn (ListingItem $item): bool => $this->matches($item, $state, $snapshot)));

        usort($items, fn (ListingItem $a, ListingItem $b): int => $this->compare($a, $b, $state->sort));

        return $items;
    }

    /**
     * How many products each value of a facet would show: the other groups' picks apply, the facet's own do not.
     *
     * @return array<string, int> value slug => count
     */
    public function counts(ListingSnapshot $snapshot, ListingState $state, string $facet): array
    {
        $counts = [];
        $others = [];

        foreach ($snapshot->facets[$facet] ?? [] as $value) {
            $heading = $value['group_id'] ?? 0;
            // A value's count leaves its own heading out (LST-03), and keeps what the other headings picked.
            $others[$heading] ??= array_values(array_filter($snapshot->items, fn (ListingItem $item): bool => $this->matches($item, $this->withoutHeading($state, $facet, $snapshot->facets[$facet], $heading), $snapshot)));
            $counts[$value['value']] = count(array_filter($others[$heading], fn (ListingItem $item): bool => array_intersect($this->ids($item, $facet), $value['option_ids']) !== []));
        }

        return $counts;
    }

    /**
     * Lowest and highest shown price among the products the non-price filters keep (placeholders of the price inputs).
     *
     * @return array{min: int|null, max: int|null} minor units
     */
    public function priceBounds(ListingSnapshot $snapshot, ListingState $state): array
    {
        $withoutPrice = new ListingState($state->values, null, null, $state->inStock, $state->onSale, $state->minRating, $state->widthMm, $state->heightMm);
        $prices = array_values(array_filter(array_map(static fn (ListingItem $item): ?int => $item->priceMinor, array_filter($snapshot->items, fn (ListingItem $item): bool => $this->matches($item, $withoutPrice, $snapshot)))));

        return ['min' => $prices === [] ? null : min($prices), 'max' => $prices === [] ? null : max($prices)];
    }

    private function matches(ListingItem $item, ListingState $state, ListingSnapshot $snapshot): bool
    {
        foreach (ListingState::OPTION_FACETS as $facet) {
            $values = $snapshot->facets[$facet] ?? [];
            $known = array_values(array_intersect($state->selected($facet), array_column($values, 'value')));

            // An unknown value in the URL is ignored (listing-filters.md edge cases), never an empty result.
            if ($known === []) {
                continue;
            }

            // Within one heading a pick widens, across headings it narrows; the feature filter holds several headings.
            foreach ($this->byHeading($values, $known) as $picked) {
                if (! $this->hasAnyValue($this->ids($item, $facet), $picked, $values)) {
                    return false;
                }
            }
        }

        if (($state->minMinor !== null || $state->maxMinor !== null) && ($item->priceMinor === null || ($state->minMinor !== null && $item->priceMinor < $state->minMinor) || ($state->maxMinor !== null && $item->priceMinor > $state->maxMinor))) {
            return false;
        }

        return (! $state->inStock || $item->inStock)
            && (! $state->onSale || $item->onSale)
            && ($state->minRating <= 0 || $item->ratingCount !== 0 && ! ($item->ratingAverage < $state->minRating))
            && $this->fits($item->minWidthMm, $item->maxWidthMm, $state->widthMm)
            && $this->fits($item->minHeightMm, $item->maxHeightMm, $state->heightMm);
    }

    /**
     * @param  list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int}>  $values
     * @param  list<string>  $picked
     * @return list<list<string>> the picked values, one list per heading
     */
    private function byHeading(array $values, array $picked): array
    {
        $headings = [];

        foreach ($values as $value) {
            if (in_array($value['value'], $picked, true)) {
                $headings[$value['group_id'] ?? 0][] = $value['value'];
            }
        }

        return array_values($headings);
    }

    /**
     * @param  list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int}>  $values
     */
    private function withoutHeading(ListingState $state, string $facet, array $values, int $heading): ListingState
    {
        $own = array_column(array_filter($values, static fn (array $value): bool => ($value['group_id'] ?? 0) === $heading), 'value');

        return $state->withValues($facet, array_values(array_diff($state->selected($facet), $own)));
    }

    /**
     * @param  list<int>  $ids  what the product carries for this facet
     * @param  list<string>  $selected
     * @param  list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int, group_label?: string, quick?: bool}>  $values
     */
    private function hasAnyValue(array $ids, array $selected, array $values): bool
    {
        return array_any($values, fn (array $value): bool => in_array($value['value'], $selected, true) && array_intersect($ids, $value['option_ids']) !== []);
    }

    /**
     * @return list<int>
     */
    private function ids(ListingItem $item, string $facet): array
    {
        return $facet === ListingFacets::COLOUR ? array_column($item->colours, 'id') : $item->optionIds;
    }

    private function fits(?int $min, ?int $max, ?int $wanted): bool
    {
        return $wanted === null || (($min === null || $wanted >= $min) && ($max === null || $wanted <= $max));
    }

    private function compare(ListingItem $a, ListingItem $b, string $sort): int
    {
        $primary = match ($sort) {
            'best_selling' => $b->soldQuantity <=> $a->soldQuantity,
            'newest' => $b->publishedAt <=> $a->publishedAt,
            'price_asc' => ($a->priceMinor ?? PHP_INT_MAX) <=> ($b->priceMinor ?? PHP_INT_MAX),
            'price_desc' => ($b->priceMinor ?? -1) <=> ($a->priceMinor ?? -1),
            'rating' => [$b->ratingAverage, $b->ratingCount] <=> [$a->ratingAverage, $a->ratingCount],
            default => $a->position <=> $b->position,
        };

        return $primary !== 0 ? $primary : $a->productId <=> $b->productId;
    }
}
