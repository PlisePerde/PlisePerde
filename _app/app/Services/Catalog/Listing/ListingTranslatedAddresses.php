<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Models\Category;

/**
 * The query a filtered, sorted or paged category view has in another language (listing-filters.md §5): parameter names and
 * option values are those of the target language, a value without a counterpart there is dropped, and a page number past the end
 * of that language's list becomes its last page. The hreflang tags stay on the plain category.
 */
final readonly class ListingTranslatedAddresses
{
    public function __construct(private ListingCatalog $catalog, private ListingParams $params, private ListingService $listing) {}

    /**
     * @return array<string, string> empty for the plain first page
     */
    public function query(Category $category, ListingState $state, string $source, string $target): array
    {
        if (! $state->hasFilters() && $state->isDefaultSort() && $state->page === 1) {
            return [];
        }

        $translated = $this->translate($state, $this->catalog->snapshot($category, $source)->facets, $this->catalog->snapshot($category, $target)->facets);

        if ($state->page > 1) {
            $translated = $translated->withPage(min($state->page, $this->listing->result($category, $target, $translated)['last_page']));
        }

        return $this->params->query($translated, $target);
    }

    /**
     * A value is the same filter in two languages when it stands for at least one of the same options.
     *
     * @param  array<string, list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int, group_label?: string, quick?: bool}>>  $source
     * @param  array<string, list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int, group_label?: string, quick?: bool}>>  $target
     */
    public function translate(ListingState $state, array $source, array $target): ListingState
    {
        $values = [];

        foreach (ListingState::OPTION_FACETS as $facet) {
            $ids = [];

            foreach ($source[$facet] ?? [] as $value) {
                if (in_array($value['value'], $state->selected($facet), true)) {
                    array_push($ids, ...$value['option_ids']);
                }
            }

            $slugs = [];

            foreach ($target[$facet] ?? [] as $value) {
                if (array_intersect($value['option_ids'], $ids) !== []) {
                    $slugs[] = $value['value'];
                }
            }

            if ($slugs !== []) {
                sort($slugs);
                $values[$facet] = $slugs;
            }
        }

        return new ListingState($values, $state->minMinor, $state->maxMinor, $state->inStock, $state->onSale, $state->minRating, $state->widthMm, $state->heightMm, $state->sort);
    }
}
