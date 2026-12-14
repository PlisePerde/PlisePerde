<section class="container-page section-space-bottom flex min-w-0 flex-wrap items-start gap-group pt-stack lg:gap-x-10" aria-label="{{ __('store.filters.title') }}" x-data="filterSheet" x-on:keydown.escape.window="closeFilters()" data-listing data-listing-page="{{ $state->page }}" data-page-name="{{ app(\App\Services\Catalog\Listing\ListingParams::class)->name('page', $locale) }}">
    @if ($languageAddresses !== null)
        <span hidden data-language-addresses="{{ json_encode($languageAddresses, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) }}"></span>
    @endif
    {{-- The one Filter and Sort bar of a phone; it stays under the app bar while the list scrolls. --}}
    <div class="listing-toolbar flex w-full min-w-0 flex-wrap gap-action bg-surface py-2 lg:hidden" data-listing-toolbar>
        <x-store.button variant="secondary" class="min-w-0 flex-1" x-on:click="openFilters()" aria-haspopup="dialog" x-bind:aria-expanded="filters" data-filter-button>
            {{ __('listing.filter_button', ['count' => $state->activeFilterCount()]) }}
        </x-store.button>
        <x-store.button variant="secondary" class="min-w-0 flex-1" x-on:click="$dispatch('open-listing-sort', { trigger: $el })" aria-haspopup="dialog" data-sort-button>{{ __('listing.sort_button') }}</x-store.button>
    </div>

    <div class="backdrop-strong fixed inset-0 z-(--z-backdrop) lg:hidden" aria-hidden="true" x-cloak x-show="filters" x-on:click="closeFilters()" data-filter-backdrop></div>

    {{-- Below lg the sidebar is a bottom sheet with the dialog contract (LST-16, LST-17): the title and the actions stand still and the filters scroll between them, except on a very short screen. From lg it is a plain form. --}}
    <form wire:submit.prevent aria-label="{{ __('store.filters.title') }}" class="flex w-full min-w-0 shrink-0 basis-64 flex-col gap-form-section max-lg:hidden lg:w-64 lg:max-w-64" x-bind:class="{ 'max-lg:hidden': ! filters, 'max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-(--z-sheet) max-lg:max-h-(--sheet-max-height) max-lg:gap-0 max-lg:overscroll-contain max-lg:border-t max-lg:border-border max-lg:bg-surface max-lg:shadow-overlay short:max-lg:overflow-y-auto': filters }" x-bind:role="filters ? 'dialog' : null" x-bind:aria-modal="filters ? 'true' : null" x-bind:aria-labelledby="filters ? 'filter-panel-title' : null" x-trap.noscroll.inert="filters" data-filter-panel>
        <div class="flex shrink-0 items-center justify-between gap-action border-b border-border px-card py-2 lg:hidden">
            <h2 id="filter-panel-title" x-ref="filterTitle" tabindex="-1" class="type-card-title min-w-0 break-words">{{ __('store.filters.title') }}</h2>
            <x-store.icon-button icon="x-mark" :label="__('store.close')" x-on:click="closeFilters()" />
        </div>

        <div class="flex min-w-0 flex-col gap-form-section max-lg:min-h-0 max-lg:overflow-y-auto max-lg:p-card short:max-lg:shrink-0 short:max-lg:overflow-visible" data-filter-body>
        @foreach ($filterPlan as $filter)
            @if ($filter['key'] === 'features')
                @foreach (collect($result['facets']['features'] ?? [])->groupBy('group_id') as $groupId => $values)
                    <x-store.filter-group :label="$values->first()['group_label']" :collapsible="true" :open="$filter['open']" wire:key="feature-{{ $groupId }}">
                        <x-store.facet-values facet="features" :values="$values->all()" />
                    </x-store.filter-group>
                @endforeach
            @elseif (isset($result['facets'][$filter['key']]))
                @php($facet = $filter['key'])
                @php($values = $result['facets'][$facet])
                <x-store.filter-group :label="__('listing.groups.'.$facet)" :collapsible="true" :open="$filter['open']" wire:key="facet-{{ $facet }}">
                    <x-store.facet-values :facet="$facet" :values="$values" />
                </x-store.filter-group>
            @elseif ($filter['key'] === 'price' && $priceBand !== null)
            @php($priceLabel = __('listing.groups.price', ['currency' => $currency]))
            <x-store.filter-group :label="$priceLabel" :collapsible="true" :open="$filter['open']" wire:key="facet-price">
                <div x-on:store-price-range-change.debounce.500ms="$wire.setPriceRange($event.detail.low, $event.detail.high)" data-price-filter>
                    <x-store.price-range name="price" :label="$priceLabel" :legend-hidden="true" :min="$priceBand['min']" :max="$priceBand['max']" :step="$priceBand['step']" :low="$priceBand['low']" :high="$priceBand['high']" :currency="$currency" />
                </div>
            </x-store.filter-group>
            @elseif ($filter['key'] === 'availability')
            <x-store.filter-group :label="__('listing.groups.availability')" :collapsible="true" :open="$filter['open']">
                <x-store.checkbox name="stock" :label="__('listing.in_stock')" :checked="$state->inStock" wire:click="toggleFlag('stock')" />
                <x-store.checkbox name="sale" :label="__('listing.on_sale')" :checked="$state->onSale" wire:click="toggleFlag('sale')" />
            </x-store.filter-group>
            @elseif ($filter['key'] === 'rating')
            <x-store.filter-group :label="__('listing.groups.rating')" :collapsible="true" :open="$filter['open']">
                @foreach (config('listing.rating_thresholds') as $stars)
                    <x-store.radio name="rating" :value="(string) $stars" :label="trans_choice('listing.rating_from', $stars, ['stars' => $stars])" :checked="$state->minRating === $stars" wire:model.live="rating" />
                @endforeach
            </x-store.filter-group>
            @elseif ($filter['key'] === 'size')
            <x-store.filter-group :label="__('listing.groups.size')" :collapsible="true" :open="$filter['open']">
                <div class="grid grid-cols-2 gap-2">
                    <x-store.field name="width" :label="__('listing.width_cm')" :error="$widthError ? __('listing.range_error', ['min' => 1, 'max' => $maxSizeCm]) : null"><x-store.input name="width" type="number" min="1" inputmode="numeric" wire:model.live.debounce.500ms="width" :error="$widthError ? __('listing.range_error', ['min' => 1, 'max' => $maxSizeCm]) : null" /></x-store.field>
                    <x-store.field name="height" :label="__('listing.height_cm')" :error="$heightError ? __('listing.range_error', ['min' => 1, 'max' => $maxSizeCm]) : null"><x-store.input name="height" type="number" min="1" inputmode="numeric" wire:model.live.debounce.500ms="height" :error="$heightError ? __('listing.range_error', ['min' => 1, 'max' => $maxSizeCm]) : null" /></x-store.field>
                </div>
            </x-store.filter-group>
            @endif
        @endforeach

        </div>

        <div class="flex shrink-0 flex-wrap gap-action border-t border-border px-card pt-2 pb-safe-gap lg:hidden" data-filter-footer>
            @if ($chips !== [])
                <x-store.button type="button" variant="secondary" wire:click="clearAll">{{ __('listing.clear_all') }}</x-store.button>
            @endif
            <x-store.button type="button" variant="dark" class="min-w-0 flex-1" x-on:click="closeFilters()">{{ $result['total'] === 0 ? __('listing.no_results') : trans_choice('listing.show_results', $result['total'], ['count' => $result['total']]) }}</x-store.button>
        </div>
    </form>

    <div class="flex min-w-0 flex-[999_1_34rem] flex-col gap-group" x-data="listingView" wire:loading.class="opacity-60" wire:loading.attr="aria-busy" wire:target="toggle,toggleFlag,clearFilter,clearAll,removeChip,removeApplied,removeLastFilter,setPriceRange,min,max,rating,width,height,sort,loadMore">
        @php($quick = collect($result['facets']['features'] ?? [])->where('quick', true))
        @if ($quick->isNotEmpty())
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('listing.quick_filters') }}" data-quick-filters>
                <x-store.facet-values facet="features" :values="$quick->values()->all()" />
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-x-stack gap-y-title-desc">
            <div class="flex flex-wrap items-center gap-x-stack">
                <x-store.result-count :total="$result['total']" tabindex="-1" data-listing-count />
                @if ($rangeText !== null)
                    <p class="type-data max-sm:sr-only" data-listing-range>{{ $rangeText }}</p>
                @endif
                @if (app(\App\Services\Cart\FabricSamples::class)->enabled())
                    <x-store.button variant="secondary" size="sm" class="group gap-2" :href="app(\App\Services\Routing\StorePages::class)->url('samples')" data-sample-link><x-store.icon name="swatch" size="sm" />{{ __('samples.cta') }}<x-store.icon name="arrow-right" size="sm" class="transition-transform motion-safe:group-hover:translate-x-0.5" /></x-store.button>
                @endif
            </div>
            <div class="flex flex-wrap items-end justify-end gap-stack">
                @include('store.partials.column-picker')
                <div class="flex" role="group" aria-label="{{ __('listing.view_label') }}">
                    <x-store.icon-button icon="squares-2x2" :label="__('listing.view_grid')" class="border border-border-strong aria-pressed:bg-surface-inverse aria-pressed:text-text-inverse aria-pressed:hover:bg-surface-inverse" aria-pressed="true" x-bind:aria-pressed="view === 'grid'" x-on:click="choose('grid')" data-view-grid />
                    <x-store.icon-button icon="list-bullet" :label="__('listing.view_list')" class="border border-s-0 border-border-strong aria-pressed:bg-surface-inverse aria-pressed:text-text-inverse aria-pressed:hover:bg-surface-inverse" aria-pressed="false" x-bind:aria-pressed="view === 'list'" x-on:click="choose('list')" data-view-list />
                </div>
                <x-store.sort-select name="sort" :options="$sortOptions" :selected="$sort" :auto="false" wire:model.live="sort" class="max-lg:hidden" />
            </div>
        </div>

        {{-- On a phone sorting opens in a bottom sheet (PWA-24). --}}
        <x-store.bottom-sheet name="listing-sort" :title="__('store.sort.label')">
            <x-store.fieldset :legend="__('store.sort.label')" legend-hidden gap="gap-0">
                @foreach ($sortOptions as $value => $label)
                    <x-store.radio name="sort-sheet" :value="(string) $value" :label="$label" :checked="$sort === (string) $value" wire:model.live="sort" x-on:change="$dispatch('close-listing-sort')" />
                @endforeach
            </x-store.fieldset>
        </x-store.bottom-sheet>

        @if ($chips !== [])
            <x-store.applied-filters :filters="collect($chips)->values()->map(fn (array $chip, int $position): array => ['key' => $chip['key'].'|'.$chip['value'].'|'.$position, 'label' => $chip['label']])->all()" remove-action="removeApplied" :clear-action="count($chips) > 1 ? 'clearAll' : null" data-chips />
        @endif

        @if ($result['items'] === [])
            <x-store.empty-state :title="$chips === [] ? __('store.category_empty') : __('listing.no_results')" :description="$chips === [] && $relatedCategories !== [] ? __('store.category_empty_hint') : null">
                @if ($chips !== [])
                    <div class="flex flex-wrap justify-center gap-3">
                        <x-store.button type="button" variant="secondary" wire:click="clearAll">{{ __('listing.clear_all') }}</x-store.button>
                        @if ($lastFilter !== '' && count($chips) > 1)
                            <x-store.button type="button" variant="secondary" wire:click="removeLastFilter" data-remove-last>{{ __('listing.remove_last', ['label' => end($chips)['label']]) }}</x-store.button>
                        @endif
                    </div>
                @elseif ($relatedCategories !== [])
                    <x-store.subcategory-tiles :categories="$relatedCategories" :label="__('listing.other_categories')" :bare="true" data-related-categories />
                @else
                    <x-store.button variant="primary" :href="app(\App\Services\Routing\ContentUrl::class)->home()">{{ __('errors.actions.home') }}</x-store.button>
                @endif
            </x-store.empty-state>
        @else
            @if ($firstPage > 1)
                <x-store.link :href="$pageUrl($firstPage - 1)" class="tap type-label inline-flex min-h-11 items-center underline">{{ __('listing.previous') }}</x-store.link>
            @endif

            <div x-bind:data-view="view" x-bind:data-columns="columns" data-columns-default="{{ $columns }}" data-view="grid" data-listing-grid>
                <x-store.grid>
                    @foreach ($result['items'] as $item)
                    <li wire:key="product-{{ $item->productId }}" data-listing-item tabindex="-1">
                        <x-store.product-card :card="app(\App\Services\Store\ListingCards::class)->card($item, $notifyArea)" :priority="$loop->first" />
                    </li>
                    @endforeach
                </x-store.grid>
            </div>

            @if ($result['last_page'] > 1)
                <nav aria-label="{{ __('store.pagination') }}" class="flex flex-col items-center gap-4">
                    {{-- The numbered addresses stay in the page for search engines and for a visit without scripts (ADR-0761). --}}
                    <ul role="list" class="flex flex-wrap justify-center border-t border-s border-border" data-crawl-pagination>
                        @foreach (range(1, $result['last_page']) as $page)
                            <li class="border-e border-b border-border">
                                @if ($page === $state->page)
                                    <span aria-current="page" class="tap type-data inline-flex min-w-11 items-center justify-center bg-action-primary px-3 text-action-primary-fg">{{ $page }}</span>
                                @else
                                    <x-store.link :href="$pageUrl($page)" class="tap type-data inline-flex min-w-11 items-center justify-center px-3 hover:bg-surface-muted" :aria-label="__('store.page_number', ['page' => $page])">{{ $page }}</x-store.link>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    {{-- A later page opened by its own address does not hold the earlier ones: the control names the range on the screen. --}}
                    @php($listedFrom = (($firstPage - 1) * $result['per_page']) + 1)
                    <x-store.load-more id="listing-more" :from="$listedFrom" :shown="$listedFrom - 1 + count($result['items'])" :total="$result['total']" :next-url="$state->page < $result['last_page'] ? $pageUrl($state->page + 1) : null" :action="$state->page < $result['last_page'] ? 'loadMore' : null" />
                </nav>
            @endif
        @endif
    </div>
    <div class="hidden" wire:ignore><x-store.analytics-event :event="$listEvent" /></div>
</section>
