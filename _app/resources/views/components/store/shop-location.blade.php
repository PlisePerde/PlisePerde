@props(['heading'])

@php($shop = app(\App\Services\Store\ShopLocation::class))

{{-- Address, opening hours and a map that loads only on a click; everything comes from the contact settings. --}}
<div {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-shop-location>
    <address class="flex min-w-0 flex-col gap-title-desc not-italic">
        <h2 class="type-section-title">{{ __('store.showroom.address') }}</h2>
        <p class="type-body wrap-anywhere">{{ $shop->address() }}</p>
        <x-store.link class="tap inline-flex w-fit items-center underline" :href="$shop->mapShareUrl()" rel="noopener">{{ __('store.showroom.directions') }}</x-store.link>
    </address>

    <div class="flex min-w-0 flex-col gap-title-desc">
        <h2 class="type-section-title">{{ __('store.showroom.hours') }}</h2>
        <dl class="type-body grid grid-cols-[minmax(0,auto)_minmax(0,1fr)] gap-x-6 gap-y-1 break-words">
            @foreach ($shop->weeklyHours(app()->getLocale()) as $day => $range)
                <dt>{{ __('store.showroom.days.'.$day) }}</dt>
                <dd>{{ $range === '' ? __('store.showroom.closed') : $range }}</dd>
            @endforeach
        </dl>
    </div>

    @if (($specialDays = $shop->specialDays(app()->getLocale())) !== [])
        <div class="flex min-w-0 flex-col gap-title-desc" data-special-days>
            <h2 class="type-section-title">{{ __('service_visits.special_days') }}</h2>
            <dl class="type-body grid grid-cols-[minmax(0,auto)_minmax(0,1fr)] gap-x-6 gap-y-1 break-words">
                @foreach ($specialDays as $special)
                    <dt>{{ $special['date'] }}</dt>
                    <dd>{{ $special['hours'] === '' ? __('store.showroom.closed') : $special['hours'] }}</dd>
                @endforeach
            </dl>
        </div>
    @endif

    @if (($holidayNotice = $shop->holidayNotice(app()->getLocale())) !== null)
        <p class="type-body border border-border p-card">{{ $holidayNotice }}</p>
    @endif

    {{ $slot }}

    <div x-data="{ loaded: false }" class="border border-border">
        <button type="button" x-show="!loaded" x-on:click="loaded = true" class="tap flex w-full items-center justify-center px-card py-section text-sm underline">{{ __('store.showroom.load_map') }}</button>
        <template x-if="loaded">
            <iframe src="{{ $shop->mapEmbedUrl() }}" title="{{ $heading }}" class="h-80 w-full" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </template>
    </div>
</div>
