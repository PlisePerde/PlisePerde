@php
    $number = static fn (int|string $value): string => \Illuminate\Support\Number::format((int) $value, locale: app()->getLocale());
    $steps = \App\Services\Regions\DealerNetwork::APPLICATION_STEPS;
    $dealerCode = app(\App\Services\Identity\DealerCode::class)->format(1);
@endphp

{{-- The dealership page (spec 108, ADR-0846): first the network board (the home country's provinces as a plate board, then Europe as a wall of flags, the main markets first and large), then the five stops from the form to a dealer price, then the guide beside the application panel. Every place comes from the records and settings (DealerNetwork). --}}
@if ($network !== null)
    <div class="section-space-bottom min-w-0">
    <section class="full-bleed min-w-0 border-y border-border bg-surface-muted py-section" aria-labelledby="dealer-network-title" data-dealer-network>
        <div class="container-page flex min-w-0 flex-col gap-section">
            <x-store.measured-heading id="dealer-network-title" :title="$networkTitle" :intro="__('store.corporate.dealer.network_intro')" />

            @if ($network['home'] !== null && $network['provinces'] !== [])
                <div class="flex min-w-0 flex-col gap-group" data-dealer-home>
                    <h3 class="dealer-board-head" data-dealer-country="{{ $network['home']['code'] }}">
                        <x-store.flag-art :code="$network['home']['code']" class="dealer-board-flag" />
                        <span class="type-section-title min-w-0 break-words">{{ $network['home']['name'] }}</span>
                        <span class="type-data ms-auto shrink-0 tabular-nums text-text-muted">{{ __('store.corporate.dealer.provinces', ['count' => $number(count($network['provinces']))]) }}@if ($network['home']['currency_code'] !== null) · {{ $network['home']['currency_code'] }}@endif</span>
                    </h3>
                    <ol role="list" class="plate-board" aria-label="{{ $network['home']['name'] }}">
                        @foreach ($network['provinces'] as $province)
                            <li class="plate" title="{{ $province['name'] }}" data-dealer-province="{{ $province['code'] }}">
                                <span class="plate-band" aria-hidden="true">{{ $network['home']['code'] }}</span>
                                <span class="plate-code tabular-nums" aria-hidden="true">{{ $province['code'] }}</span>
                                <span class="plate-name">{{ $province['name'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif

            @if ($network['featured'] !== [] || $network['others'] !== [])
                <div class="flex min-w-0 flex-col gap-group" data-dealer-europe>
                    <h3 class="dealer-board-head">
                        <span class="type-section-title min-w-0 break-words">{{ __('store.corporate.dealer.europe_title') }}</span>
                        <span class="type-data ms-auto shrink-0 tabular-nums text-text-muted">{{ __('store.corporate.dealer.europe_count', ['count' => $number(count($network['featured']) + count($network['others']))]) }}</span>
                    </h3>
                    @if ($network['featured'] !== [])
                        <ul role="list" class="dealer-flags">
                            @foreach ($network['featured'] as $country)
                                <li class="dealer-flag" data-dealer-country="{{ $country['code'] }}" data-dealer-featured>
                                    <x-store.flag-art :code="$country['code']" class="dealer-flag-art" />
                                    <span class="type-card-title min-w-0 break-words">{{ $country['name'] }}</span>
                                    <span class="type-caption text-text-muted">{{ $country['zone'] !== null ? $country['zone'].' · '.$country['currency_code'] : __('store.corporate.dealer.terms') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($network['others'] !== [])
                        <ul role="list" class="dealer-chips">
                            @foreach ($network['others'] as $country)
                                <li class="dealer-chip" data-dealer-country="{{ $country['code'] }}" @if ($country['zone'] === null) title="{{ __('store.corporate.dealer.terms') }}" @endif>
                                    <x-store.flag-art :code="$country['code']" class="dealer-chip-art" />
                                    <span class="type-label min-w-0 break-words">{{ $country['name'] }}</span>
                                    @if ($country['zone'] === null)
                                        <span class="sr-only">({{ __('store.corporate.dealer.terms') }})</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            <div class="flex min-w-0">
                <x-store.button href="#dealer-form" variant="primary" size="lg" class="w-full gap-2 sm:w-auto" data-dealer-apply>
                    {{ __('store.corporate.dealer.apply') }}
                    <x-store.icon name="arrow-down" size="sm" />
                </x-store.button>
            </div>
        </div>
    </section>
    </div>
@endif

<section class="container-page section-space-bottom flex min-w-0 flex-col gap-group" aria-labelledby="dealer-track-title" data-dealer-track>
    <x-store.measured-heading id="dealer-track-title" :title="__('store.corporate.dealer.track_title')" :intro="__('store.corporate.dealer.track_intro')" />
    <ol role="list" class="dealer-track">
        @foreach ($steps as $index => $step)
            <li class="dealer-stop" data-dealer-stop="{{ $step }}">
                <span class="dealer-stop-mark tabular-nums" aria-hidden="true">{{ sprintf('%02d', $index + 1) }}</span>
                <div class="flex min-w-0 flex-col gap-title-desc-tight">
                    <h3 class="type-card-title break-words">{{ __('store.corporate.dealer.steps.'.$step.'.title') }}</h3>
                    <p class="type-description">{{ __('store.corporate.dealer.steps.'.$step.'.text', ['code' => $dealerCode]) }}</p>
                    @if ($step === 'account')
                        <span class="dealer-stop-sample type-data tabular-nums" aria-hidden="true">{{ $dealerCode }}</span>
                    @elseif ($step === 'order')
                        <span class="dealer-stop-sample type-eyebrow" aria-hidden="true">{{ __('store.cart.dealer_price') }}</span>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</section>

<div class="container-page section-space-bottom grid min-w-0 grid-cols-1 gap-section lg:grid-cols-12">
    @if ($blocks !== [])
        <article class="step-list min-w-0 lg:col-span-7" data-dealer-text>
            <x-store.content-blocks :blocks="$blocks" />
        </article>
    @endif
    <section id="dealer-form" @class(['flex min-w-0 scroll-mt-24 flex-col gap-group self-start border border-border-emphasis p-card lg:sticky lg:top-24', 'lg:col-span-5' => $blocks !== [], 'lg:col-span-8' => $blocks === []]) aria-labelledby="dealer-form-heading" data-dealer-form>
        <div class="flex min-w-0 flex-col gap-title-desc">
            <h2 id="dealer-form-heading" class="type-section-title">{{ __('store.corporate.dealer.title') }}</h2>
            <p class="type-description">{{ __('store.corporate.dealer.text') }}</p>
        </div>
        <livewire:store.dealer-application-form />
    </section>
</div>
