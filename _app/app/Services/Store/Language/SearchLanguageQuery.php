<?php

declare(strict_types=1);

namespace App\Services\Store\Language;

use App\Models\Slug;
use App\Services\Catalog\Listing\ListingFacets;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Catalog\Listing\ListingState;
use App\Services\Catalog\Listing\ListingTranslatedAddresses;
use App\Services\Search\ProductSearch;
use App\Services\Search\SearchProductCards;
use App\Services\Search\SearchResultFilters;

/**
 * The query of the results page in another language: the typed words stay as typed, the filters and the sort order take that
 * language's parameter names and values, and a value without a counterpart there is dropped (ARA-47, LST-06).
 */
final readonly class SearchLanguageQuery
{
    private const string WORDS = 'q';

    public function __construct(
        private ListingParams $params,
        private ListingTranslatedAddresses $listing,
        private ListingFacets $facets,
        private ProductSearch $search,
        private SearchProductCards $cards,
        private SearchResultFilters $filters,
    ) {}

    /**
     * @param  array<array-key, mixed>  $query
     * @return array<array-key, mixed>
     */
    public function translate(array $query, string $source, string $target): array
    {
        $state = $this->params->state($this->params->rawFromQuery($query, $source), $source);
        $category = $query[$this->filters->categoryParam($source)] ?? null;
        $owned = array_map(fn (string $key): string => $this->params->name($key, $source), array_keys(ListingParams::KEYS));
        $other = array_diff_key($query, array_flip([...$owned, $this->filters->categoryParam($source)]));

        if ($this->hasOptionValues($state)) {
            $state = $this->withTargetValues($state, $query, $source, $target);
        }

        $translated = $other + $this->params->query($state, $target);
        $slug = is_string($category) ? $this->categorySlug($category, $source, $target) : null;

        return $slug === null ? $translated : $translated + [$this->filters->categoryParam($target) => $slug];
    }

    private function hasOptionValues(ListingState $state): bool
    {
        return array_any(ListingState::OPTION_FACETS, static fn (string $facet): bool => $state->selected($facet) !== []);
    }

    /**
     * @param  array<array-key, mixed>  $query
     */
    private function withTargetValues(ListingState $state, array $query, string $source, string $target): ListingState
    {
        $words = $query[self::WORDS] ?? null;
        $words = is_string($words) ? trim($words) : '';
        $hits = $words !== '' && $this->search->enoughCharacters($words) ? $this->search->find($words, $source, config()->integer('search.rerank_pool')) : [];
        $items = $this->cards->for(array_column($hits, 'product_id'), $source);

        return $this->listing->translate($state, $this->facets->build($items, $source), $this->facets->build($items, $target));
    }

    private function categorySlug(string $slug, string $source, string $target): ?string
    {
        $id = Slug::query()->where('locale', $source)->where('slug', $slug)->whereNotNull('category_id')->value('category_id');
        $translated = $id === null ? '' : Slug::valueOf('category_id', (int) $id, $target);

        return $translated === '' ? null : $translated;
    }
}
