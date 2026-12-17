<x-store.layout :title="$title" :description="__('contact_page.intro')" :canonical="$canonical" :alternates="$alternates" store-page="contact" page-type="content" :json-ld="$jsonLd">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :title="$title" :description="__('contact_page.intro')" :breadcrumbs="$breadcrumbs" :schema="false" />

    @php($shop = app(\App\Services\Store\ShopLocation::class))

    {{-- Two columns (spec 098 §2): the channels two by two and the week's hours on the left, the form on the right. --}}
    <section class="container-page section-space-bottom grid min-w-0 grid-cols-1 gap-section lg:grid-cols-2" aria-label="{{ $title }}" data-contact-grid>
        <div class="flex min-w-0 flex-col border border-border" data-contact-info>
            <h2 class="type-section-title p-card break-words">{{ __('store.footer_contact.title') }}</h2>

            @if ($channels !== [])
                <ul role="list" class="grid grid-cols-2 gap-px border-y border-border bg-border" data-contact-links>
                    @foreach ($channels as $channel)
                        <li @class(['flex min-w-0 bg-surface', 'col-span-2' => $loop->last && $loop->count % 2 === 1])>
                            <x-store.link :href="$channel['url']" rel="noopener" :mark="false" class="tap group flex min-h-28 w-full min-w-0 flex-col justify-between gap-stack p-card transition-colors duration-(--duration-base) hover:bg-surface-muted focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus active:bg-surface-sunken" data-contact-channel="{{ $channel['key'] }}">
                                <span class="flex items-center justify-between gap-2 text-text-muted">
                                    <x-store.icon :name="$channel['icon']" class="transition-colors duration-(--duration-base) group-hover:text-action-primary" />
                                    <x-store.icon name="arrow-up-right" size="sm" class="transition-transform duration-(--duration-base) group-hover:translate-x-0.5 group-hover:-translate-y-0.5 motion-reduce:transition-none" />
                                </span>
                                <span class="flex min-w-0 flex-col gap-title-desc-tight">
                                    <span class="type-eyebrow text-text-muted">{{ __('store.footer_contact.'.$channel['key']) }}</span>
                                    <span class="type-card-title wrap-anywhere">{{ $channel['value'] }}</span>
                                </span>
                            </x-store.link>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (array_filter($week, static fn (array $day): bool => $day['hours'] !== '') !== [])
                <div class="group/hours flex min-w-0 flex-col gap-stack p-card" data-shop-hours data-hours="{{ json_encode($openingHours, JSON_THROW_ON_ERROR) }}" data-timezone="{{ $timezone }}" data-locale="{{ app()->getLocale() }}" data-soon-minutes="{{ config()->integer('store.hours_soon_minutes') }}" data-open="{{ __('store.hours.open') }}" data-closing="{{ __('store.hours.closing') }}" data-opening="{{ __('store.hours.opening') }}" data-closed="{{ __('store.hours.closed') }}" data-closed-only="{{ __('store.hours.closed_only') }}" data-today="{{ __('store.hours.today') }}" data-tomorrow="{{ __('store.hours.tomorrow') }}" data-day="{{ __('store.hours.day') }}">
                    <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-3 gap-y-2">
                        <h3 class="type-card-title flex items-center gap-2"><x-store.icon name="clock" size="sm" class="text-text-muted" />{{ __('store.footer_hours') }}</h3>
                        <p class="type-caption inline-flex items-center gap-2 border border-border px-2 py-1" data-hours-status role="status" hidden>
                            <span aria-hidden="true" class="size-2 shrink-0 bg-border-strong group-data-[state=open]/hours:bg-success group-data-[state=closing]/hours:bg-warning group-data-[state=opening]/hours:bg-warning group-data-[state=closed]/hours:bg-danger"></span>
                            <span data-hours-text></span>
                        </p>
                    </div>
                    <ul role="list" class="type-body border-t border-border" data-hours-list>
                        @foreach ($week as $day)
                            <li class="flex items-baseline justify-between gap-3 border-b border-border px-2 py-2 tabular-nums data-today:border-surface-inverse data-today:bg-surface-inverse data-today:font-semibold data-today:text-text-inverse" data-hours-day="{{ $day['key'] }}">
                                <span class="min-w-0 break-words">{{ $day['name'] }}</span>
                                <span class="shrink-0">{{ $day['hours'] !== '' ? $day['hours'] : __('store.hours.day_closed') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if (($holidayNotice = $shop->holidayNotice(app()->getLocale())) !== null)
                        <p class="type-body border-s-2 border-border-emphasis ps-card">{{ $holidayNotice }}</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="min-w-0 border border-border p-card" data-contact-form-panel>
            <livewire:store.contact-form />
        </div>
    </section>

    {{-- The showroom: kept from the earlier page, below the two columns; the map loads only on a click (no third-party request before). --}}
    <section class="full-bleed min-w-0 border-y border-border bg-surface-muted py-section" aria-labelledby="contact-address-title" data-contact-address>
        <div class="container-page grid min-w-0 grid-cols-1 gap-section lg:grid-cols-2">
            <address class="flex min-w-0 flex-col gap-stack not-italic">
                <h2 id="contact-address-title" class="type-section-title">{{ __('store.showroom.address') }}</h2>
                <p class="type-page-title wrap-anywhere">{{ $shop->address() }}</p>
                @if ($info)
                    <p class="type-description max-w-prose text-text-muted">{{ $info }}</p>
                @endif
                <div class="flex flex-wrap gap-action">
                    @if ($shop->mapShareUrl() !== '')
                        <x-store.button variant="secondary" :href="$shop->mapShareUrl()" rel="noopener" data-contact-directions>{{ __('store.showroom.directions') }}</x-store.button>
                    @endif
                    <x-store.button variant="ghost" :href="$appointmentUrl" data-contact-appointment>{{ __('contact_page.appointment') }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
                </div>
            </address>
            <div x-data="{ loaded: false }" class="flex min-h-48 min-w-0 border border-border bg-surface" x-bind:class="loaded && 'min-h-80'" data-contact-map>
                <button type="button" x-show="!loaded" x-on:click="loaded = true" class="tap group flex w-full flex-col items-center justify-center gap-2 text-text-muted transition-colors duration-(--duration-base) hover:bg-surface-muted hover:text-text-strong focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus">
                    <x-store.icon name="map-pin" />
                    <span class="type-label underline">{{ __('store.showroom.load_map') }}</span>
                </button>
                <template x-if="loaded">
                    <iframe src="{{ $shop->mapEmbedUrl() }}" title="{{ $title }}" class="min-h-80 w-full flex-1" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </template>
            </div>
        </div>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
