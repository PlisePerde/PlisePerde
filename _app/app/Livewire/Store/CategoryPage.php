<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Models\Category;
use App\Models\Slug;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Automations\BackInStockCardLink;
use App\Services\Catalog\Listing\CategoryFilterPlan;
use App\Services\Catalog\Listing\ListingCategory;
use App\Services\Catalog\Listing\ListingCategoryLinks;
use App\Services\Catalog\Listing\ListingChips;
use App\Services\Catalog\Listing\ListingFacets;
use App\Services\Catalog\Listing\ListingFlagCounts;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Catalog\Listing\ListingPriceBand;
use App\Services\Catalog\Listing\ListingSeo;
use App\Services\Catalog\Listing\ListingService;
use App\Services\Catalog\Listing\ListingSorts;
use App\Services\Catalog\Listing\ListingState;
use App\Services\Catalog\Listing\NarrowingFacets;
use App\Services\Regions\BaseCurrency;
use App\Services\Routing\ContentUrl;
use App\Services\Store\Language\ContentLanguageTargets;
use App\Services\Store\RelatedCategories;
use App\Settings\AppearanceSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Number;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The category listing: filters, sort and page live in the URL (LST-01) under parameter names of the page's language (LST-06).
 * The component only holds that state; ListingService does the work. Option groups are comma lists, never arrays (LST-10).
 */
final class CategoryPage extends Component
{
    /** The only properties a filter reset may touch; sort and paging have their own handling. */
    private const array FILTER_PROPERTIES = ['color', 'light', 'mechanism', 'fabric', 'mounting', 'features', 'min', 'max', 'stock', 'sale', 'rating', 'width', 'height'];

    #[Locked]
    public int $categoryId = 0;

    #[Locked]
    public string $locale = '';

    #[Locked]
    public string $basePath = '';

    public string $color = '';

    public string $light = '';

    public string $mechanism = '';

    public string $fabric = '';

    public string $mounting = '';

    public string $features = '';

    public string $min = '';

    public string $max = '';

    public string $stock = '';

    public string $sale = '';

    public string $rating = '';

    public string $width = '';

    public string $height = '';

    public string $sort = '';

    public int $pageNo = 1;

    /** True while a Livewire update request is handled (not on the first render). */
    private bool $isUpdate = false;

    /** The filter changed last, offered again as "remove the last filter" when nothing matches (listing-filters.md §7). */
    public string $lastFilter = '';

    /** First page on screen; "load more" keeps the pages before the current one visible. */
    #[Locked]
    public int $firstPage = 1;

    public function mount(int $categoryId, string $basePath): void
    {
        $this->categoryId = $categoryId;
        $this->basePath = $basePath;
        $this->locale = app()->getLocale();
        // The page parameter is read once from the address of a crawled link; "show more" never writes it back (ADR-0761).
        $requested = request()->query(app(ListingParams::class)->name('page', $this->locale));
        $this->pageNo = max(1, is_string($requested) && ctype_digit($requested) ? (int) $requested : $this->pageNo);
        $this->firstPage = $this->pageNo;
    }

    public function hydrate(): void
    {
        $this->isUpdate = true;
        if ($this->locale !== '') {
            app()->setLocale($this->locale);
        }
    }

    /**
     * Query parameter names are the page language's (LST-06); "except" keeps defaults out of the URL (LST-10).
     *
     * @return array<string, array{as: string, except: mixed, history: bool}>
     */
    protected function queryString(): array
    {
        $listingParams = app(ListingParams::class);
        $locale = $this->locale !== '' ? $this->locale : app()->getLocale();
        $query = [];

        // A filter change adds a history entry; the page number never reaches the address (listing-filters.md §5, ADR-0761).
        foreach (array_diff(array_keys(ListingParams::KEYS), ['page']) as $key) {
            $query[$key] = ['as' => $listingParams->name($key, $locale), 'except' => '', 'history' => true];
        }

        return $query;
    }

    public function updated(string $name): void
    {
        if (($name === 'min' || $name === 'max') && app(ListingParams::class)->hasReversedPriceRange(['min' => $this->min, 'max' => $this->max])) {
            [$this->min, $this->max] = [$this->max, $this->min];
        }

        if (in_array($name, self::FILTER_PROPERTIES, true) && $this->{$name} !== '') {
            $this->lastFilter = $name;
        }

        if ($name !== 'pageNo') {
            $this->pageNo = 1;
            $this->firstPage = 1;
        }

        if ($name === 'sort' && $this->sort === app(ListingParams::class)->sortValue(config()->string('listing.default_sort'), $this->locale)) {
            $this->sort = '';
        }
    }

    /**
     * Adds or removes one value of an option facet (color, light, mechanism, fabric, mounting).
     */
    public function toggle(string $facet, string $value): void
    {
        if (! in_array($facet, ListingState::OPTION_FACETS, true)) {
            return;
        }

        $selected = array_filter(explode(',', $this->{$facet}), static fn (string $slug): bool => $slug !== '');

        // A value that would leave the list empty is shown as disabled and cannot be picked, even by a hand-made request (LST-04).
        if (! in_array($value, $selected, true) && $this->isDisabled($facet, $value)) {
            return;
        }
        $selected = in_array($value, $selected, true) ? array_values(array_diff($selected, [$value])) : [...$selected, $value];
        sort($selected);
        $this->{$facet} = implode(',', array_unique($selected));
        $this->updated($facet);
    }

    public function toggleFlag(string $flag): void
    {
        if (in_array($flag, ['stock', 'sale'], true)) {
            $this->{$flag} = $this->{$flag} === '1' ? '' : '1';
            $this->updated($flag);
        }
    }

    public function clearFilter(string $key): void
    {
        $keys = $key === 'price' ? ['min', 'max'] : ($key === 'size' ? ['width', 'height'] : [$key]);

        foreach ($keys as $property) {
            if (in_array($property, self::FILTER_PROPERTIES, true)) {
                $this->{$property} = '';
            }
        }

        $this->updated($key);
    }

    /**
     * Drops the picks of one filter group of the panel (spec 096): a facet, the price or size pair, the two availability flags, the
     * rating, or one heading of the feature groups.
     */
    public function clearGroup(string $key, int $featureGroup = 0): void
    {
        if ($key === 'availability') {
            $this->stock = '';
            $this->sale = '';
            $this->updated('stock');

            return;
        }

        if ($key === ListingFacets::FEATURES && $featureGroup > 0) {
            $inGroup = array_column(array_filter(
                app(ListingService::class)->result($this->category(), $this->locale, $this->state())['facets'][ListingFacets::FEATURES] ?? [],
                static fn (array $value): bool => ($value['group_id'] ?? 0) === $featureGroup,
            ), 'value');
            $this->features = implode(',', array_values(array_diff(array_filter(explode(',', $this->features)), $inGroup)));
            $this->updated('features');

            return;
        }

        $this->clearFilter($key);
    }

    public function clearAll(): void
    {
        foreach (self::FILTER_PROPERTIES as $property) {
            $this->{$property} = '';
        }

        $this->updated('color');
    }

    /**
     * Removes one chip and moves the focus to its neighbour, "clear all" or the result heading (listing-filters.md §3).
     */
    public function removeChip(string $key, string $value, int $position): void
    {
        if ($value === '') {
            $this->clearFilter($key);
        } else {
            $this->toggle($key, $value);
        }

        $this->dispatch('listing-chip-removed', position: $position);
    }

    /**
     * A chip of x-store.applied-filters hands over one key: filter, value and position, joined by a bar.
     */
    public function removeApplied(string $token): void
    {
        [$key, $value, $position] = array_pad(explode('|', $token, 3), 3, '');

        $this->removeChip($key, $value, (int) $position);
    }

    public function removeLastFilter(): void
    {
        if (in_array($this->lastFilter, self::FILTER_PROPERTIES, true)) {
            if (in_array($this->lastFilter, ListingState::OPTION_FACETS, true)) {
                $values = array_filter(explode(',', $this->{$this->lastFilter}));
                array_pop($values);
                $this->{$this->lastFilter} = implode(',', $values);
                $this->updated($this->lastFilter);
            } else {
                $this->clearFilter(in_array($this->lastFilter, ['min', 'max'], true) ? 'price' : (in_array($this->lastFilter, ['width', 'height'], true) ? 'size' : $this->lastFilter));
            }
        }

        $this->lastFilter = '';
    }

    /**
     * The two ends of the price slider, in minor units; the URL keeps whole units in `min` and `max` (LST-17).
     */
    public function setPriceRange(int $lowMinor, int $highMinor): void
    {
        $bounds = app(ListingService::class)->result($this->category(), $this->locale, $this->state())['price_bounds'];
        ['min' => $min, 'max' => $max] = app(ListingPriceBand::class)->limits($bounds, $lowMinor, $highMinor);

        if ($min === $this->min && $max === $this->max) {
            return;
        }

        [$this->min, $this->max] = [$min, $max];
        $this->updated($max !== '' ? 'max' : 'min');
    }

    public function loadMore(): void
    {
        $before = count(app(ListingService::class)->result($this->category(), $this->locale, $this->state(), $this->firstPage)['items']);
        $this->pageNo++;
        $added = count(app(ListingService::class)->result($this->category(), $this->locale, $this->state(), $this->firstPage)['items']) - $before;

        // The screen reader hears how many cards arrived and the focus moves to the first new one (listing-filters.md §5).
        $this->dispatch('listing-loaded-more', first: $before, message: trans_choice('listing.loaded_more', $added, ['count' => $added]));
    }

    /**
     * Back or a reload: brings back the cards "show more" had added before the shopper left (PWA-15, ADR-0761).
     */
    public function restorePages(int $page): void
    {
        // The render clamps the number to the last page.
        $this->pageNo = max($this->pageNo, min($page, $this->firstPage + config()->integer('listing.max_restored_pages') - 1));
    }

    /**
     * The head of a Livewire-updated listing: canonical and robots follow the same rules as the server-rendered address (LST-07, LST-08).
     */
    private function dispatchHead(): void
    {
        // The first render already carries the server's own head; only an update has to correct it.
        if (! $this->isUpdate) {
            return;
        }

        $state = $this->state();
        $seo = app(ListingSeo::class);
        $slug = Slug::valueOf('category_id', $this->categoryId, $this->locale);

        if ($slug !== '') {
            $params = app(ListingParams::class);
            $order = array_map(fn (string $key): string => $params->name($key, $this->locale), array_keys(ListingParams::KEYS));

            // The address shows no page number, so the head describes the first page on screen.
            $shown = $state->withPage($this->firstPage);
            $this->dispatch('listing-head', order: $order, pageName: $params->name('page', $this->locale), canonical: $seo->canonical(app(ContentUrl::class)->absolute($slug, $this->locale), $shown, $this->locale), robots: $seo->robots($shown));
        }
    }

    private function category(): Category
    {
        return app(ListingCategory::class)->find($this->categoryId);
    }

    private function isDisabled(string $facet, string $value): bool
    {
        $facets = app(ListingService::class)->result($this->category(), $this->locale, $this->state())['facets'];

        return array_any($facets[$facet] ?? [], static fn (array $option): bool => $option['value'] === $value && $option['disabled']);
    }

    public function render(): View
    {
        // An event dispatched from dehydrate() would be too late for this response, so the head goes out while rendering.
        $this->dispatchHead();

        $listingParams = app(ListingParams::class);
        $state = $this->state();
        $category = $this->category();
        $result = app(ListingService::class)->result($category, $this->locale, $state, $this->firstPage);

        if ($this->pageNo < 1 || $this->pageNo > $result['last_page'] || $this->firstPage < 1 || $this->firstPage > $this->pageNo) {
            $this->pageNo = min(max(1, $this->pageNo), $result['last_page']);
            $this->firstPage = min(max(1, $this->firstPage), $this->pageNo);
            $state = $this->state();
            $result = app(ListingService::class)->result($category, $this->locale, $state, $this->firstPage);
        }

        $filterPlan = app(CategoryFilterPlan::class)->for($category);

        return view('livewire.store.category-page', [
            'state' => $state,
            'result' => $result,
            // The panel draws only groups that can change the list (LST-22); the chips and quick filters keep every value.
            'panelFacets' => app(NarrowingFacets::class)->filter($result['facets'], $result['total']),
            'priceNarrows' => app(ListingPriceBand::class)->narrows($result['price_bounds'], $state),
            'flags' => app(ListingFlagCounts::class)->for($category, $this->locale, $state, array_values(array_map(intval(...), config()->array('listing.rating_thresholds')))),
            'categoryLinks' => in_array('categories', array_column($filterPlan, 'key'), true) ? app(ListingCategoryLinks::class)->for($category, $this->locale) : [],
            'foldAfter' => config()->integer('listing.folded_after'),
            // A filter changes the address without a page load: the language switch is told where this view lives in every language.
            'languageAddresses' => $this->isUpdate ? app(ContentLanguageTargets::class)->of($category, $this->locale, $this->queryFor($state)) : null,
            // The first render reports the list; filtering afterwards stays on the same list.
            'listEvent' => $this->isUpdate ? null : app(EcommerceEvents::class)->viewList($result['items'], (string) ($category->translated('name', $this->locale) ?? '')),
            'filterPlan' => $filterPlan,
            'chips' => app(ListingChips::class)->for($state, $result['facets'], $this->locale),
            'sortOptions' => $this->sortOptions($listingParams),
            'pageUrl' => fn (int $page): string => $this->basePath.($this->queryFor($state->withPage($page)) === [] ? '' : '?'.http_build_query($this->queryFor($state->withPage($page)))),
            'currency' => app(BaseCurrency::class)->code(),
            'columns' => app(AppearanceSettings::class)->listing_columns,
            'priceBand' => app(ListingPriceBand::class)->for($result['price_bounds'], $state),
            'maxSizeCm' => Number::format(config()->integer('listing.max_size_cm'), locale: $this->locale),
            'notifyArea' => array_any($result['items'], static fn (ListingItem $item): bool => ! $item->inStock) && app(BackInStockCardLink::class)->isOpenIn('category'),
            'rangeText' => $result['total'] === 0 ? null : __('listing.range', ['from' => (($this->firstPage - 1) * $result['per_page']) + 1, 'to' => (($this->firstPage - 1) * $result['per_page']) + count($result['items']), 'total' => $result['total']]),
            'relatedCategories' => $result['items'] === [] && ! $state->hasFilters() ? app(RelatedCategories::class)->for($category, $this->locale) : [],
            'widthError' => $this->width !== '' && $state->widthMm === null,
            'heightError' => $this->height !== '' && $state->heightMm === null,
        ]);
    }

    private function state(): ListingState
    {
        $raw = [];

        foreach (array_keys(ListingParams::KEYS) as $key) {
            $raw[$key] = $key === 'page' ? (string) $this->pageNo : $this->{$key};
        }

        return app(ListingParams::class)->state($raw, $this->locale);
    }

    /**
     * @return array<string, string>
     */
    private function queryFor(ListingState $state): array
    {
        return app(ListingParams::class)->query($state, $this->locale);
    }

    /**
     * @return array<string, string> URL value => label; the default sort has the empty value
     */
    private function sortOptions(ListingParams $listingParams): array
    {
        $options = [];

        foreach (app(ListingSorts::class)->offered() as $key) {
            $options[$key === config()->string('listing.default_sort') ? '' : $listingParams->sortValue($key, $this->locale)] = (string) __('listing.sorts.'.$key, [], $this->locale);
        }

        return $options;
    }
}
