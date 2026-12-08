@props(['filters', 'categoryParam', 'query', 'layout' => 'row'])

@php
    $locale = app()->getLocale();
    $params = app(\App\Services\Catalog\Listing\ListingParams::class);
    $state = $filters['state'];
    $currency = app(\App\Services\Pricing\PriceDisplay::class)->currencyCode(app(\App\Services\Pricing\PriceDisplay::class)->zone());
    $minorPerUnit = config()->integer('pricing.minor_per_unit');
    // column stands beside the results from the large breakpoint; below it both layouts are the same.
    $column = $layout === 'column';
    $sorts = [];

    foreach (app(\App\Services\Catalog\Listing\ListingSorts::class)->offered() as $key) {
        $isDefault = $key === config()->string('listing.default_sort');
        $sorts[$isDefault ? '' : $params->sortValue($key, $locale)] = $isDefault ? __('search_results.sort_relevance') : __('listing.sorts.'.$key);
    }
@endphp

<form method="get" action="{{ app(\App\Services\Routing\StorePages::class)->url('search') }}" aria-label="{{ __('search_results.filters_title') }}" @class(['grid min-w-0 gap-field-gap border border-border p-card sm:grid-cols-2', 'lg:grid-cols-6 lg:items-end' => ! $column, 'lg:grid-cols-1 lg:border-0 lg:p-0' => $column]) data-search-filters>
    <input type="hidden" name="q" value="{{ $query }}">
    @if ($filters['categories'] !== [])
        <x-store.field :name="$categoryParam" :label="__('search_results.category')">
            <x-store.select :name="$categoryParam" :options="['' => __('search_results.all_categories')] + $filters['categories']" :selected="$filters['category']" />
        </x-store.field>
    @endif
    @if ($filters['colours'] !== [])
        <x-store.field :name="$params->name('color', $locale)" :label="__('search_results.colour')">
            <x-store.select :name="$params->name('color', $locale)" :options="['' => __('search_results.all_colours')] + $filters['colours']" :selected="implode(',', $state->selected('color'))" />
        </x-store.field>
    @endif
    <x-store.field :name="$params->name('min', $locale)" :label="__('search_results.price_min', ['currency' => $currency])">
        <x-store.input :name="$params->name('min', $locale)" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" :value="$state->minMinor === null ? '' : intdiv($state->minMinor, $minorPerUnit)" />
    </x-store.field>
    <x-store.field :name="$params->name('max', $locale)" :label="__('search_results.price_max', ['currency' => $currency])">
        <x-store.input :name="$params->name('max', $locale)" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" :value="$state->maxMinor === null ? '' : intdiv($state->maxMinor, $minorPerUnit)" />
    </x-store.field>
    <x-store.field :name="$params->name('sort', $locale)" :label="__('store.sort.label')">
        <x-store.select :name="$params->name('sort', $locale)" :options="$sorts" :selected="$state->isDefaultSort() ? '' : $params->sortValue($state->sort, $locale)" />
    </x-store.field>
    <x-store.checkbox :name="$params->name('stock', $locale)" value="1" :label="__('search_results.in_stock_only')" :checked="$state->inStock" />
    <div @class(['flex flex-wrap items-center gap-action sm:col-span-2', 'lg:col-span-6' => ! $column, 'lg:col-span-1' => $column])>
        <x-store.button type="submit" variant="secondary">{{ __('search_results.apply') }}</x-store.button>
        @if ($filters['active'] || ! $state->isDefaultSort())
            <x-store.link class="tap type-label inline-flex items-center underline" :href="app(\App\Services\Routing\StorePages::class)->url('search', ['q' => $query])">{{ __('search_results.reset') }}</x-store.link>
        @endif
    </div>
</form>
