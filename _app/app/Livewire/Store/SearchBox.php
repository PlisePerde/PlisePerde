<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Routing\StorePages;
use App\Services\Search\PopularSearches;
use App\Services\Search\ProductSearch;
use App\Services\Search\SearchCorpus;
use App\Services\Search\SearchLatency;
use App\Services\Search\SearchLog;
use App\Services\Search\SearchSuggestions;
use App\Services\Security\RateLimits;
use App\Settings\SearchSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Live suggestions while typing (debounced by `search.suggest_debounce_ms`, ARA-32). Livewire drops the answer of a
 * request a newer keystroke replaced, so an old list never overwrites a new one (ARA-33). Enter opens the results page.
 */
final class SearchBox extends Component
{
    private const int SUGGESTIONS = 6;

    public string $query = '';

    /** Which header carries this box: the one under the phone app bar opens in place and needs ids of its own. */
    #[Locked]
    public string $placement = 'header';

    #[Locked]
    public string $locale = '';

    /** The header box reads the popular searches when it is first focused, so no page pays a query for a closed box (AC-PERF-05). */
    #[Locked]
    public bool $deferPopular = false;

    public bool $popularLoaded = false;

    /** Suggestions are only asked for words typed here, never for a query the page arrived with (it shows its results). */
    public bool $typed = false;

    /** Set while the search rate limit holds suggestions back, so the box says so instead of showing nothing. */
    private bool $limited = false;

    /** Every match of the typed words, shown or not. */
    private int $total = 0;

    public function updatedQuery(): void
    {
        $this->typed = true;
    }

    public function loadPopular(): void
    {
        $this->popularLoaded = true;
    }

    public function mount(): void
    {
        $this->locale = app()->getLocale();
    }

    /**
     * @return array<string, list<array<string, mixed>>> group => items
     */
    public function suggestions(): array
    {
        $this->limited = false;
        $this->total = 0;

        if (! $this->typed || ! app(ProductSearch::class)->enoughCharacters($this->query)) {
            return [];
        }

        if (! $this->underLimit()) {
            $this->limited = true;

            return [];
        }

        $started = hrtime(true);
        $found = app(SearchSuggestions::class)->search($this->query, $this->locale);
        app(SearchLatency::class)->record((hrtime(true) - $started) / 1_000_000);
        $this->total = $found['total'];

        return $found['groups'];
    }

    /**
     * A clicked suggestion counts as a completed search (ARA-53); typing alone never does.
     */
    public function recordPick(int $found): void
    {
        if (! app(ProductSearch::class)->enoughCharacters($this->query) || ! $this->underLimit()) {
            return;
        }

        $most = config()->integer('search.results_pool') + config()->integer('search.content_page_limit') * count(SearchCorpus::GROUPS);
        app(SearchLog::class)->record($this->query, $this->locale, max(0, min($found, $most)), session()->getId());
        $this->skipRender();
    }

    /**
     * Popular products and categories under the recent and popular searches (ARA-39).
     *
     * @return array{products: list<array<string, mixed>>, categories: list<array{name: string, url: string}>}
     */
    public function idle(): array
    {
        return $this->showsIdle() ? app(SearchSuggestions::class)->idle($this->locale) : ['products' => [], 'categories' => []];
    }

    private function showsIdle(): bool
    {
        return ! app(ProductSearch::class)->enoughCharacters($this->query) && (! $this->deferPopular || $this->popularLoaded);
    }

    /**
     * Popular searches shown while the box is empty or too short to search (SCN-12, ARA-39).
     *
     * @return list<array{name: string, url: string}>
     */
    public function popular(): array
    {
        if (! $this->showsIdle()) {
            return [];
        }

        $limit = (int) (app(SearchSettings::class)->suggest_limit_per_group['popular'] ?? self::SUGGESTIONS);
        $pages = app(StorePages::class);

        return array_map(fn (string $term): array => ['name' => $term, 'url' => $pages->url('search', ['q' => $term], $this->locale)], app(PopularSearches::class)->for($this->locale, $limit));
    }

    public function render(): View
    {
        $groups = $this->suggestions();
        $settings = app(SearchSettings::class);

        return view('livewire.store.search-box', [
            'groups' => $groups,
            'empty' => $groups === [] && ! $this->limited && $this->typed && app(ProductSearch::class)->enoughCharacters($this->query),
            'limited' => $this->limited,
            'popular' => $this->popular(),
            'idle' => $this->idle(),
            'total' => $this->total,
            'inline' => $this->placement === 'bar',
            'prefix' => match ($this->placement) {
                'bar' => 'bar-',
                'page' => 'page-',
                default => '',
            },
            'debounce' => max(0, $settings->suggest_debounce_ms),
            'minChars' => max(1, $settings->suggest_min_chars),
            'recentLimit' => max(0, $settings->recent_max_items),
        ]);
    }

    private function underLimit(): bool
    {
        $limit = app(RateLimits::class)->values('search');
        $key = 'search-suggest:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
            return false;
        }

        RateLimiter::hit($key, $limit['decay_seconds']);

        return true;
    }
}
