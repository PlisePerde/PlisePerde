<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Automations\BackInStockVisibility;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Routing\PagePaginator;
use App\Services\Routing\StorePages;
use App\Settings\AppearanceSettings;
use App\Settings\SearchSettings;

/**
 * Everything the results page /arama/ shows for one request: the ranked product cards after the visitor's filters, one page at
 * a time, then every other match by group (ARA-04, ARA-63), the automatic correction or the "did you mean" link
 * (ARA-20…ARA-23) and the help a page without any result offers (ARA-48). The count it reports is everything the typed words
 * themselves found.
 */
final readonly class SearchResultsPage
{
    /** Query parameter that keeps the typed words: no automatic correction. */
    public const string EXACT_PARAM = 'exact';

    public function __construct(
        private ProductSearch $search,
        private ContentSearch $content,
        private SearchProductCards $cards,
        private SearchResultFilters $filters,
        private SpellSuggestion $spelling,
        private SearchSuggestions $suggestions,
        private SearchHelp $help,
        private SearchSettings $settings,
        private BackInStockVisibility $backInStock,
        private StorePages $pages,
        private ListingParams $params,
    ) {}

    /**
     * @param  array<array-key, mixed>  $input  the request query
     * @return array<string, mixed> view data of store.search
     */
    public function for(string $query, array $input, string $locale): array
    {
        $tooShort = $query !== '' && ! $this->search->enoughCharacters($query);
        $searchable = $query !== '' && ! $tooShort;
        $typed = $searchable ? $this->matches($query, $locale) : ['hits' => [], 'content' => []];
        $found = count($typed['hits']) + ContentSearch::count($typed['content']);
        $correction = $searchable ? $this->correction($query, $locale, $found, ($input[self::EXACT_PARAM] ?? null) === '1') : null;
        $applied = $correction !== null && $correction['applied'];
        $matches = $applied ? $correction : $typed;
        $shownQuery = $applied ? $correction['query'] : $query;
        $items = $this->cards->for(array_column($matches['hits'], 'product_id'), $locale);
        $filtered = $this->filters->apply($items, $input, $locale);
        $paginator = $this->paginator($filtered['items'], $filtered['state']->page, $input, $locale);
        $content = $this->suggestions->marked($matches['content'], $shownQuery, $locale, config()->integer('search.content_page_limit'));

        return [
            'query' => $query,
            'shownQuery' => $shownQuery,
            'tooShort' => $tooShort,
            'found' => $found,
            'results' => $paginator->items(),
            'productCount' => count($filtered['items']),
            'paginator' => $paginator,
            'firstUrl' => $this->pages->url('search', $this->withoutPage($input, $locale), $locale),
            'hasMatches' => $items !== [],
            // A changed filter starts again from the first page.
            'filters' => [...$filtered, 'state' => $filtered['state']->withPage(1)],
            'categoryParam' => $this->filters->categoryParam($locale),
            'autoCorrected' => $applied
                ? ['corrected' => $this->spelling->display($correction['query'], $locale), 'originalUrl' => $this->pages->url('search', ['q' => $query, self::EXACT_PARAM => '1'], $locale)]
                : null,
            'suggestion' => $correction !== null && ! $applied
                ? ['query' => $this->spelling->display($correction['query'], $locale), 'url' => $this->pages->url('search', ['q' => $correction['query']], $locale)]
                : null,
            'content' => $content,
            'contentPreview' => config()->integer('search.content_page_preview'),
            'help' => $searchable && $items === [] && $content === [] ? $this->help->for($locale) : null,
            'notify' => $this->backInStock->isVisible('search'),
        ];
    }

    /**
     * @return array{hits: array<int, array{product_id: int, name: string, rank: int}>, content: array<string, list<array{name: string, url: string}>>}
     */
    private function matches(string $query, string $locale): array
    {
        return ['hits' => $this->search->find($query, $locale, config()->integer('search.results_pool')), 'content' => $this->content->find($query, $locale)];
    }

    /**
     * @param  list<ListingItem>  $items
     * @param  array<array-key, mixed>  $input
     * @return PagePaginator<int, ListingItem>
     */
    private function paginator(array $items, int $page, array $input, string $locale): PagePaginator
    {
        $perPage = max(1, app(AppearanceSettings::class)->products_per_page);
        $page = min($page, max(1, (int) ceil(count($items) / $perPage)));

        $paginator = new PagePaginator(array_slice($items, ($page - 1) * $perPage, $perPage), count($items), $perPage, $page, [
            'path' => $this->pages->url('search', [], $locale),
            'pageName' => $this->params->name('page', $locale),
        ]);

        return $paginator->appends($this->withoutPage($input, $locale));
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    private function withoutPage(array $input, string $locale): array
    {
        return array_diff_key($input, [$this->params->name('page', $locale) => true]);
    }

    /**
     * At or below `search.typo_trigger_max_results` results the words are checked: with nothing found the corrected search is
     * shown at once, with a few found it is only offered. A correction that finds nothing is not mentioned at all.
     *
     * @return array{query: string, hits: array<int, array{product_id: int, name: string, rank: int}>, content: array<string, list<array{name: string, url: string}>>, applied: bool}|null
     */
    private function correction(string $query, string $locale, int $found, bool $exact): ?array
    {
        if ($found > max(0, $this->settings->typo_trigger_max_results)) {
            return null;
        }

        $corrected = $this->spelling->suggest($query, $locale);

        if ($corrected === null) {
            return null;
        }

        $matches = $this->matches($corrected, $locale);

        if ($matches['hits'] === [] && $matches['content'] === []) {
            return null;
        }

        return ['query' => $corrected, ...$matches, 'applied' => $found === 0 && ! $exact];
    }
}
