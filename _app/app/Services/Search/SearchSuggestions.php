<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Automations\BackInStockVisibility;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\PriceDisplay;
use App\Services\Store\StoreMenu;
use App\Settings\SearchSettings;

/**
 * The live suggestions of the search box (SCN-11, ARA-34), in groups: products first, then categories, then pages, blog posts,
 * questions and legal texts. Products come from the product search with picture, starting price and stock; the other groups
 * from the content search. Only published content with a ready translation in the visitor's language is offered (ARA-05), each
 * group capped by `search.suggest_limit_per_group` ("product" for products, "other" for every other group). When nothing at
 * all is found, the corrected spelling is shown (ARA-22). The empty box offers popular products and categories (ARA-39).
 */
final readonly class SearchSuggestions
{
    public function __construct(
        private ProductSearch $products,
        private ContentSearch $content,
        private SearchSettings $settings,
        private SearchQuery $queries,
        private SearchProductCards $cards,
        private SearchHighlighter $highlighter,
        private PriceDisplay $display,
        private BackInStockVisibility $backInStock,
        private MoneyFormatter $money,
        private SpellSuggestion $spelling,
        private SearchHelp $help,
        private StoreMenu $menu,
    ) {}

    /**
     * @return array<string, list<array{name: string, url: string, parts?: list<array{text: string, match: bool}>, image?: string|null, price?: string|null, inStock?: bool, notifyUrl?: string|null}>> group => items; empty groups are left out
     */
    public function for(string $query, string $locale): array
    {
        return $this->search($query, $locale)['groups'];
    }

    /**
     * @return array{groups: array<string, list<array{name: string, url: string, parts?: list<array{text: string, match: bool}>, image?: string|null, price?: string|null, inStock?: bool, notifyUrl?: string|null}>>, total: int} total counts every match, not only the ones shown
     */
    public function search(string $query, string $locale): array
    {
        if (! $this->products->enoughCharacters($query)) {
            return ['groups' => [], 'total' => 0];
        }

        $pool = config()->integer('search.results_pool');
        $hits = $this->products->find($query, $locale, $pool);
        $content = $this->content->find($query, $locale);
        $shown = $this->queries->limited($query);

        // Nothing found: the box shows what the corrected spelling finds, as the results page does (ARA typo tolerance).
        if ($hits === [] && $content === [] && ($corrected = $this->spelling->suggest($query, $locale)) !== null) {
            $hits = $this->products->find($corrected, $locale, $pool);
            $content = $this->content->find($corrected, $locale);
            $shown = $hits === [] && $content === [] ? $shown : $this->spelling->display($corrected, $locale);
        }

        $total = count($hits) + ContentSearch::count($content);
        $productLimit = $this->limit('product');
        $products = $this->productItems(array_column(array_slice($hits, 0, $productLimit), 'product_id'), $shown, $locale);
        $groups = ['products' => $products, ...$this->marked($content, $shown, $locale, $this->limit('other'))];

        return ['groups' => array_filter($groups, static fn (array $items): bool => $items !== []), 'total' => $total];
    }

    /**
     * @param  array<string, list<array{name: string, url: string}>>  $groups  what ContentSearch found
     * @return array<string, list<array{name: string, url: string, parts: list<array{text: string, match: bool}>}>> at most "limit" per group, the matching words marked
     */
    public function marked(array $groups, string $query, string $locale, int $limit): array
    {
        $limited = $this->queries->limited($query);

        return array_filter(array_map(
            fn (array $items): array => array_map(fn (array $item): array => [...$item, 'parts' => $this->highlighter->parts($item['name'], $limited, $locale)], array_slice($items, 0, max(0, $limit))),
            $groups,
        ), static fn (array $items): bool => $items !== []);
    }

    /**
     * What the empty box offers after the recent and popular searches: popular products, then categories; a count of 0 in the
     * panel leaves a part out.
     *
     * @return array{products: list<array{name: string, url: string, parts: list<array{text: string, match: bool}>, image?: string|null, price?: string|null, inStock?: bool, notifyUrl?: string|null}>, categories: list<array{name: string, url: string}>}
     */
    public function idle(string $locale): array
    {
        $products = max(0, $this->settings->idle_product_count);
        $categories = max(0, $this->settings->idle_category_count);

        return [
            'products' => $products === 0 ? [] : $this->productItems(array_column($this->help->bestSellers($locale, $products), 'productId'), '', $locale),
            'categories' => $categories === 0 ? [] : array_map(static fn (array $category): array => ['name' => $category['name'], 'url' => $category['url']], $this->menu->rootsIn($locale, $categories)),
        ];
    }

    private function limit(string $key): int
    {
        return (int) ($this->settings->suggest_limit_per_group[$key] ?? config()->integer('search.suggest_fallback_limits.'.$key));
    }

    /**
     * @param  list<int>  $productIds  in the order to keep
     * @return list<array{name: string, url: string, parts: list<array{text: string, match: bool}>, image: string|null, price: string|null, inStock: bool, notifyUrl: string|null}>
     */
    private function productItems(array $productIds, string $query, string $locale): array
    {
        $notify = $this->backInStock->isVisible('search');
        $zone = $this->display->zone();

        return array_map(fn (ListingItem $item): array => [
            'name' => $item->name,
            'url' => $item->url,
            'parts' => $this->highlighter->parts($item->name, $query, $locale),
            'image' => $item->image?->thumb,
            'price' => $item->priceMinor === null ? null : $this->money->format($this->display->money($item->priceMinor, $zone), $locale),
            'inStock' => $item->inStock,
            'notifyUrl' => $notify && ! $item->inStock ? $item->url.'#notify' : null,
        ], $this->cards->for($productIds, $locale));
    }
}
