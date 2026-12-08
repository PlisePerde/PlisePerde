<x-store.layout :title="__('store.search_page.title')" robots="noindex, follow" page-type="search">
    <x-slot:header>
        <x-store.header :live-search="false" />
    </x-slot:header>

    <x-store.page-header type="search" :schema="false" :title="$query === '' ? __('store.search_page.title') : __('page_header.results_for', ['query' => $query])" :description="__('page_header.descriptions.search')" :meta="$query === '' || $tooShort || ($productCount === 0 && $content !== []) ? null : trans_choice('store.category_count', $productCount, ['count' => $productCount])" :breadcrumbs="[['label' => app(\App\Settings\GeneralSettings::class)->brand_name, 'url' => app(\App\Services\Routing\ContentUrl::class)->home()], ['label' => __('store.search_page.title')]]">
        @if ($query !== '')
            <x-store.button variant="secondary" x-data x-on:click="document.getElementById('q')?.focus()">{{ __('page_header.edit_search') }}</x-store.button>
        @endif
    </x-store.page-header>

    <section class="container-page section-space flex min-w-0 flex-col gap-group">
        <div @if ($query === '') data-search-autofocus @endif>
            <livewire:store.search-box :query="$query" />
        </div>

        @if ($autoCorrected !== null)
            <p class="type-body break-words" data-search-corrected><strong>{{ $autoCorrected['corrected'] }}</strong> {{ __('search_results.corrected_lead') }} {{ __('search_results.corrected_instead') }} <x-store.link class="tap inline-flex min-h-11 items-center underline" :href="$autoCorrected['originalUrl']">{{ $query }}</x-store.link></p>
        @endif
        @if ($suggestion !== null)
            <p class="type-body break-words">{{ __('store.search_page.did_you_mean') }} <x-store.link class="tap inline-flex min-h-11 items-center underline" :href="$suggestion['url']">{{ $suggestion['query'] }}</x-store.link>?</p>
        @endif

        @if ($query === '')
            <p class="type-description">{{ __('store.search_page.hint') }}</p>
        @elseif ($tooShort)
            <p class="type-description">{{ __('store.search_page.too_short', ['min' => app(\App\Settings\SearchSettings::class)->suggest_min_chars]) }}</p>
        @elseif (! $hasMatches && $content === [])
            <x-store.empty-results :query="$query" :suggestions="collect(app(\App\Services\Store\StoreMenu::class)->categories())->map(fn (array $category): array => ['name' => $category['name'], 'url' => $category['url']])->values()->all()">
                <x-store.button variant="primary" :href="app(\App\Services\Routing\ContentUrl::class)->home()">{{ __('errors.actions.home') }}</x-store.button>
            </x-store.empty-results>
        @elseif ($hasMatches)
            @php
                $chips = app(\App\Services\Store\SearchChips::class)->for($filters, $shownQuery, $categoryParam, app()->getLocale());
                $resetUrl = app(\App\Services\Routing\StorePages::class)->url('search', ['q' => $shownQuery]);
            @endphp
            {{-- The same listing frame as a category: one button on a phone opens the filters as a sheet, from lg they stand beside the results. --}}
            <div x-data="filterSheet" x-on:keydown.escape.window="closeFilters()" class="flex min-w-0 flex-col gap-group lg:flex-row lg:items-start lg:gap-x-10" data-search-listing>
                <div class="listing-toolbar flex min-w-0 bg-surface py-2 lg:hidden" data-listing-toolbar>
                    <x-store.button variant="secondary" class="min-w-0 flex-1" x-on:click="openFilters()" aria-haspopup="dialog" x-bind:aria-expanded="filters" data-search-filter-button>{{ __('ds2_pages.search.filter_sort', ['count' => count($chips)]) }}</x-store.button>
                </div>
                <div class="backdrop-strong fixed inset-0 z-(--z-backdrop) lg:hidden" aria-hidden="true" x-cloak x-show="filters" x-on:click="closeFilters()"></div>
                <div class="min-w-0 lg:w-64 lg:shrink-0" x-bind:data-open="filters" x-bind:class="{ 'max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-(--z-sheet) max-lg:max-h-(--sheet-max-height) max-lg:overflow-y-auto max-lg:overscroll-contain max-lg:border-t max-lg:border-border max-lg:bg-surface max-lg:shadow-overlay': filters }" x-bind:role="filters ? 'dialog' : null" x-bind:aria-modal="filters ? 'true' : null" x-bind:aria-labelledby="filters ? 'search-panel-title' : null" x-trap.noscroll.inert="filters" data-search-panel>
                    <div x-cloak x-show="filters" class="flex items-center justify-between gap-action border-b border-border px-card py-2 lg:hidden">
                        <h2 id="search-panel-title" x-ref="filterTitle" tabindex="-1" class="type-card-title min-w-0 break-words">{{ __('ds2_pages.search.panel') }}</h2>
                        <x-store.icon-button icon="x-mark" :label="__('store.close')" x-on:click="closeFilters()" />
                    </div>
                    <x-store.search-filters :filters="$filters" :category-param="$categoryParam" :query="$shownQuery" layout="column" />
                </div>

                <div class="flex min-w-0 flex-1 flex-col gap-group" x-data="listingView">
                    @if ($chips !== [])
                        <x-store.applied-filters :filters="$chips" :clear-url="$resetUrl" />
                    @endif
                    @if ($results === [])
                        <x-store.empty-state :title="__('search_results.no_filtered')">
                            <x-store.button variant="secondary" :href="$resetUrl">{{ __('search_results.reset') }}</x-store.button>
                        </x-store.empty-state>
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-stack">
                            <x-store.result-count :total="$productCount" :shown="count($results)" />
                            @include('store.partials.column-picker')
                        </div>
                        <div x-bind:data-view="view" x-bind:data-columns="columns" data-columns-default="{{ app(\App\Settings\AppearanceSettings::class)->listing_columns }}" data-view="grid" data-listing-grid>
                        <x-store.grid data-search-grid>
                            @foreach ($results as $result)
                                <li><x-store.product-card :card="app(\App\Services\Store\ListingCards::class)->card($result, $notify)" /></li>
                            @endforeach
                        </x-store.grid>
                        </div>
                        <x-store.pagination :paginator="$paginator" :first-url="$firstUrl" append="[data-search-grid]" />
                    @endif
                </div>
            </div>
        @endif

        @if ($content !== [])
            <section class="flex min-w-0 flex-col gap-title-desc" aria-labelledby="search-content-heading">
                <h2 id="search-content-heading" class="type-section-title">{{ __($hasMatches ? 'search_results.other_content' : 'search_results.content_only') }}</h2>
                @foreach ($content as $group => $items)
                    <div data-search-group="{{ $group }}">
                        <h3 class="type-eyebrow">{{ __('store.search_groups.'.$group) }}</h3>
                        <ul>
                            @foreach (array_slice($items, 0, $contentPreview) as $item)
                                <li><x-store.link class="tap inline-flex min-h-11 items-center break-words underline" :href="$item['url']">{{ $item['name'] }}</x-store.link></li>
                            @endforeach
                        </ul>
                        @if (count($items) > $contentPreview)
                            <details>
                                <summary class="tap type-label inline-flex min-h-11 cursor-pointer items-center underline">{{ __('search_results.show_more', ['count' => count($items)]) }}</summary>
                                <ul>
                                    @foreach (array_slice($items, $contentPreview) as $item)
                                        <li><x-store.link class="tap inline-flex min-h-11 items-center break-words underline" :href="$item['url']">{{ $item['name'] }}</x-store.link></li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        @if ($help !== null)
            <x-store.search-help :help="$help" />
        @endif
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
