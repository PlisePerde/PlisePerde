<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Enums\PublicationStatus;
use App\Services\Catalog\Listing\ListingFacets;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Catalog\Listing\ListingQuery;
use App\Services\Catalog\Listing\ListingSnapshot;
use App\Services\Catalog\Listing\ListingState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

/**
 * Filters and sorting of the search results (ARA-47): category, price range, colour, stock and sort, read from the same
 * language-specific URL parameters as the category pages and applied by the same listing query, so the address can be
 * shared and the back button returns to the previous choice. "Recommended" keeps the search ranking.
 */
final readonly class SearchResultFilters
{
    public function __construct(private ListingParams $params, private ListingQuery $query, private ListingFacets $facets) {}

    /**
     * @param  list<ListingItem>  $items  the matches in ranked order
     * @param  array<array-key, mixed>  $input  the request query
     * @return array{items: list<ListingItem>, state: ListingState, category: string, categories: array<string, string>, colours: array<string, string>, active: bool}
     */
    public function apply(array $items, array $input, string $locale): array
    {
        $items = array_map(static fn (ListingItem $item, int $rank): ListingItem => $item->atPosition($rank), $items, array_keys($items));
        $state = $this->params->state($this->params->rawFromQuery($input, $locale), $locale);
        $facets = $this->facets->build($items, $locale);
        [$categories, $members] = $this->categories(array_map(static fn (ListingItem $item): int => $item->productId, $items), $locale);
        $category = $input[$this->categoryParam($locale)] ?? '';
        $category = is_string($category) && isset($categories[$category]) ? $category : '';
        $inCategory = $category === '' ? $items : array_values(array_filter($items, static fn (ListingItem $item): bool => isset($members[$category][$item->productId])));

        return [
            'items' => $this->query->run(new ListingSnapshot($inCategory, $facets), $state),
            'state' => $state,
            'category' => $category,
            'categories' => $categories,
            'colours' => array_column($facets['color'] ?? [], 'label', 'value'),
            'active' => $category !== '' || $state->hasFilters(),
        ];
    }

    public function categoryParam(string $locale): string
    {
        return (string) Lang::get('search_results.params.category', [], $locale);
    }

    /**
     * The published categories the matches belong to, with the products of each.
     *
     * @param  list<int>  $productIds
     * @return array{array<string, string>, array<string, array<int, true>>} slug => name, slug => product ids
     */
    private function categories(array $productIds, string $locale): array
    {
        if ($productIds === []) {
            return [[], []];
        }

        $rows = DB::table('category_product as cp')
            ->join('categories as c', 'c.id', '=', 'cp.category_id')
            ->join('category_translations as t', static fn ($join) => $join->on('t.category_id', '=', 'c.id')->where('t.locale', $locale))
            ->join('slugs as s', static fn ($join) => $join->on('s.category_id', '=', 'c.id')->where('s.locale', $locale))
            ->where('c.status', PublicationStatus::Published->value)
            ->whereIn('cp.product_id', $productIds)
            ->orderBy('t.name')
            ->get(['cp.product_id', 't.name', 's.slug']);
        $names = [];
        $members = [];

        foreach ($rows as $row) {
            $names[(string) $row->slug] = (string) $row->name;
            $members[(string) $row->slug][(int) $row->product_id] = true;
        }

        return [$names, $members];
    }
}
