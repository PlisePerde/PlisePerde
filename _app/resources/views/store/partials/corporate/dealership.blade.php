@php
    $countryCount = app(\App\Services\Regions\DealerNetwork::class)->countryCount($regions);
    // The country wall is 2 columns on a phone and 3 from sm; a filler cell closes a short last row (DS-45t).
    $fill = ['base' => [1 => 'col-span-1'], 'sm' => [1 => 'sm:col-span-1', 2 => 'sm:col-span-2']];
    $number = static fn (int $value): string => \Illuminate\Support\Number::format($value, locale: app()->getLocale());
@endphp

{{-- The dealership page (spec 098 §5): first the network a dealer may apply from (the zones of corporate.dealer_zones, as the panel's Zones screen keeps them), then the page text beside the application panel. --}}
@if ($regions !== [])
    {{-- The band paints its own block padding, so the gap to the text below sits on a wrapper (section-space-bottom is a padding). --}}
    <div class="section-space-bottom min-w-0">
    <section class="full-bleed min-w-0 border-y border-border bg-surface-muted py-section" aria-labelledby="dealer-network-title" data-dealer-network>
        <div class="container-page flex min-w-0 flex-col gap-section">
            <x-store.measured-heading id="dealer-network-title" :title="__('store.corporate.dealer.network_title')" :intro="__('store.corporate.dealer.network_intro')" />

            {{-- On a wide screen the count, the zones and the call share the left column beside the country wall; on a phone the call closes the band, after the wall. --}}
            <div class="grid min-w-0 grid-cols-1 gap-group lg:grid-cols-12 lg:grid-rows-[auto_1fr] lg:gap-x-section">
                <div class="flex min-w-0 flex-col gap-group lg:col-span-4 lg:col-start-1 lg:row-start-1">
                    <p class="flex min-w-0 flex-col gap-title-desc-tight" data-dealer-country-count>
                        <span class="type-display tabular-nums">{{ $number($countryCount) }}</span>
                        <span class="type-card-title">{{ __('store.corporate.dealer.network_count') }}</span>
                    </p>
                    <ul role="list" class="flex min-w-0 flex-col border-t border-border-strong">
                        @foreach ($regions as $region)
                            <li class="flex min-w-0 items-baseline justify-between gap-stack border-b border-border py-3">
                                <span class="type-label min-w-0 break-words">{{ $region['name'] }}</span>
                                <span class="type-caption shrink-0 tabular-nums text-text-muted">{{ trans_choice('store.corporate.dealer.countries', count($region['countries']), ['count' => count($region['countries'])]) }} · {{ $region['currency_code'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="flex min-w-0 flex-col gap-group lg:col-span-8 lg:col-start-5 lg:row-span-2 lg:row-start-1">
                    @foreach ($regions as $region)
                        @php($single = count($region['countries']) === 1)
                        <div class="flex min-w-0 flex-col gap-3" data-dealer-region="{{ $region['key'] }}">
                            @unless ($single)
                                <h3 class="type-eyebrow flex min-w-0 items-baseline justify-between gap-stack text-text-muted">
                                    <span class="min-w-0 break-words">{{ $region['name'] }}</span>
                                    <span class="shrink-0 tabular-nums">{{ $region['currency_code'] }}</span>
                                </h3>
                            @endunless
                            <ul role="list" @class(['grid min-w-0 gap-px border border-border bg-border', 'grid-cols-2 sm:grid-cols-3' => ! $single])>
                                @foreach ($region['countries'] as $country)
                                    {{-- A one-country zone (Türkiye) is the home market: one wide dark cell with its currency; the others share the wall. --}}
                                    <li @class(['flex min-w-0 items-center gap-3 p-3', 'bg-surface' => ! $single, 'bg-surface-inverse px-card py-card text-text-inverse' => $single]) data-dealer-country="{{ $country['code'] }}">
                                        <span aria-hidden="true" @class(['type-data grid size-9 shrink-0 place-items-center border tabular-nums', 'border-border-strong text-text-strong' => ! $single, 'border-text-inverse/60 text-text-inverse' => $single])>{{ $country['code'] }}</span>
                                        <span @class(['min-w-0 break-words', 'type-label' => ! $single, 'type-card-title text-text-inverse' => $single])>{{ $country['name'] }}</span>
                                        @if ($single)
                                            <span class="type-data ms-auto shrink-0 tabular-nums text-text-inverse">{{ $region['currency_code'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                                @unless ($single)
                                    @php($rest = ['base' => \App\Services\Content\ReferenceGroups::rest(count($region['countries']), 2), 'sm' => \App\Services\Content\ReferenceGroups::rest(count($region['countries']), 3)])
                                    <li aria-hidden="true" class="{{ \Illuminate\Support\Arr::toCssClasses(['bg-surface', $rest['base'] === 0 ? 'hidden' : 'block '.$fill['base'][$rest['base']], $rest['sm'] === 0 ? 'sm:hidden' : 'sm:block '.$fill['sm'][$rest['sm']]]) }}"></li>
                                @endunless
                            </ul>
                        </div>
                    @endforeach
                </div>

                <div class="flex min-w-0 lg:col-span-4 lg:col-start-1 lg:row-start-2 lg:items-start">
                    <x-store.button href="#dealer-form" variant="primary" size="lg" class="w-full gap-2 sm:w-auto" data-dealer-apply>
                        {{ __('store.corporate.dealer.apply') }}
                        <x-store.icon name="arrow-down" size="sm" />
                    </x-store.button>
                </div>
            </div>
        </div>
    </section>
    </div>
@endif

<div class="container-page section-space-bottom grid min-w-0 grid-cols-1 gap-section lg:grid-cols-12">
    @if ($blocks !== [])
        <article class="step-list min-w-0 lg:col-span-7" data-dealer-text>
            <x-store.content-blocks :blocks="$blocks" />
        </article>
    @endif
    <section id="dealer-form" @class(['flex min-w-0 scroll-mt-24 flex-col gap-group self-start border border-border-emphasis p-card', 'lg:col-span-5' => $blocks !== [], 'lg:col-span-8' => $blocks === []]) aria-labelledby="dealer-form-heading" data-dealer-form>
        <div class="flex min-w-0 flex-col gap-title-desc">
            <h2 id="dealer-form-heading" class="type-section-title">{{ __('store.corporate.dealer.title') }}</h2>
            <p class="type-description">{{ __('store.corporate.dealer.text') }}</p>
        </div>
        <livewire:store.dealer-application-form />
    </section>
</div>
