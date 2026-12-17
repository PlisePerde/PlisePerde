@props(['columns' => []])

@php
    $general = app(\App\Settings\GeneralSettings::class);
    $legal = app(\App\Settings\LegalSettings::class);
    $contact = app(\App\Settings\ContactSettings::class);
    $brand = $general->brand_name;
    $locale = app()->getLocale();
    $version = app(\App\Services\Store\VersionHistory::class)->current();
    $pages = app(\App\Services\Routing\StorePages::class);
    $contactChannels = app(\App\Services\Store\FooterContact::class)->channels();
    $showsNewsletter = app(\App\Settings\AppearanceSettings::class)->footer_newsletter_enabled && app(\App\Services\Newsletter\Newsletter::class)->isOpen($locale);
    $newsletterErrors = session('errors')?->getBag('newsletter') ?? new \Illuminate\Support\MessageBag;
    $newsletterAnswered = session()->has('newsletter_sent') || session()->has('newsletter_failure') || $newsletterErrors->any();
    $navigation = app(\App\Services\Store\StoreNavigation::class);
    $columns = $columns !== [] ? $columns : $navigation->footerMenuColumns();
    $regionStrip = $navigation->footerRegionStrip();
    $homePath = rescue(static fn (): string => app(\App\Services\Routing\ContentUrl::class)->home(), '/', false);
    $owner = trim((string) $general->owner_name) !== '' && trim((string) $general->owner_url) !== '' ? ['name' => trim((string) $general->owner_name), 'url' => trim((string) $general->owner_url), 'logo' => app(\App\Services\Seo\StoreHead::class)->brandFileUrl($general->owner_logo)] : null;
    $commercial = array_filter([
        __('store.commercial.address') => implode(', ', array_filter([trim($contact->address_street.' '.$contact->address_neighbourhood), trim($contact->address_postal_code.' '.$contact->address_district), $contact->address_city])),
        __('store.commercial.trade_registry') => $legal->trade_registry_number,
        __('seller.chamber') => $legal->chamber_name[$locale] ?? null,
        __('store.commercial.kep') => $legal->kep_address,
        __('eu_obligations.verbis') => $legal->verbis_number,
        __('eu_obligations.eu_representative') => implode(', ', array_filter([$legal->eu_representative_name, $legal->eu_representative_address, $legal->eu_representative_email])),
    ], static fn (?string $value): bool => $value !== null && trim($value) !== '');
@endphp

<footer {{ $attributes->class('footer-deferred') }}>
    <div class="on-inverse bg-surface-inverse">
        <div class="container-wide grid gap-x-4 gap-y-6 py-section md:gap-x-6 footer-body">
            <div class="flex min-w-0 flex-col gap-stack" data-footer-brand>
                @if (($footerLogo = app(\App\Services\Seo\StoreHead::class)->brandFileUrl($general->footer_logo)) !== null)
                    <p><x-store.link :href="$homePath" :mark="false" class="tap inline-flex max-w-full" :aria-label="$brand"><img src="{{ $footerLogo }}" alt="{{ $brand }}" @if (filled($brand)) title="{{ $brand }}" @endif width="2190" height="500" class="h-auto w-full max-w-63 object-contain" loading="lazy" decoding="async"></x-store.link></p>
                @else
                    <p class="type-section-title break-words"><x-store.link :href="$homePath" :mark="false" class="tap inline-flex max-w-full" :aria-label="$brand"><x-store.brand-mark class="brightness-0 invert" /></x-store.link></p>
                @endif
                @if (trim((string) ($general->footer_description[$locale] ?? '')) !== '')
                    <p class="type-description" data-footer-description>{{ $general->footer_description[$locale] }}</p>
                @endif
                <x-store.social-links class="gap-1" link-class="text-text-body" boxed />
                <div class="flex flex-wrap gap-title-desc" data-footer-actions>
                    <x-store.button :href="$pages->url('appointment.request')" variant="primary">{{ __('store.footer_appointment') }}</x-store.button>
                    @if (($dealershipPath = app(\App\Services\Content\CorporatePages::class)->dealershipPath($locale)) !== null)
                        <x-store.button :href="$dealershipPath" variant="ghost-inverse">{{ __('store.footer_dealership') }}</x-store.button>
                    @endif
                </div>
                <x-store.google-rating />
                <x-store.store-rating class="border border-text-inverse/20 p-card-compact" />
                @if (app(\App\Settings\AppearanceSettings::class)->footer_hours_enabled && ($hourWeek = app(\App\Services\Store\OpeningHoursText::class)->week($locale)) !== [] && array_filter($hourWeek, static fn (array $day): bool => $day['hours'] !== '') !== [])
                    <div class="group/hours flex flex-col gap-title-desc border border-text-inverse/20 bg-surface-inverse-sunken p-card-compact" data-footer-hours data-hours="{{ json_encode($contact->opening_hours, JSON_THROW_ON_ERROR) }}" data-timezone="{{ $general->timezone }}" data-locale="{{ $locale }}" data-soon-minutes="{{ config()->integer('store.hours_soon_minutes') }}" data-open="{{ __('store.hours.open') }}" data-closing="{{ __('store.hours.closing') }}" data-opening="{{ __('store.hours.opening') }}" data-closed="{{ __('store.hours.closed') }}" data-closed-only="{{ __('store.hours.closed_only') }}" data-today="{{ __('store.hours.today') }}" data-tomorrow="{{ __('store.hours.tomorrow') }}" data-day="{{ __('store.hours.day') }}">
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                            <p class="type-card-title flex items-center gap-2"><x-store.icon name="clock" size="sm" />{{ __('store.footer_hours') }}</p>
                            <p class="type-caption inline-flex items-center gap-2 border border-text-inverse/20 px-2 py-1" data-hours-status hidden>
                                <span aria-hidden="true" class="size-2 shrink-0 bg-text-inverse/50 group-data-[state=open]/hours:bg-success group-data-[state=closing]/hours:bg-warning group-data-[state=opening]/hours:bg-warning group-data-[state=closed]/hours:bg-danger"></span>
                                <span data-hours-text></span>
                            </p>
                        </div>
                        <ul role="list" class="type-caption wrap-anywhere" data-hours-list>
                            @foreach ($hourWeek as $hourDay)
                                <li class="flex items-baseline justify-between gap-3 px-2 py-1 tabular-nums data-today:bg-text-inverse/10 data-today:font-semibold" data-hours-day="{{ $hourDay['key'] }}">
                                    <span>{{ $hourDay['name'] }}</span>
                                    <span>{{ $hourDay['hours'] !== '' ? $hourDay['hours'] : __('store.hours.day_closed') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($commercial !== [])
                    <dl class="flex flex-col gap-1 type-caption" data-footer-commercial>
                        @foreach ($commercial as $label => $value)
                            <div class="flex max-w-full min-w-0 flex-wrap gap-x-1"><dt>{{ $label }}:</dt><dd class="min-w-0 wrap-anywhere">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                @endif
                @if ($holidayNotice = $contact->holiday_notice[$locale] ?? null)
                    <p class="type-body">{{ $holidayNotice }}</p>
                @endif
                <x-store.link :href="$pages->url('cookie.preferences')" icon="adjustments-horizontal" data-open-cookie-preferences class="tap w-fit type-caption" data-footer-cookie-preferences>{{ __('store.cookies.preferences') }}</x-store.link>
                @php
                    $appStoreUrl = trim((string) $general->app_store_link);
                    $googlePlayUrl = trim((string) $general->google_play_link);
                @endphp
                @if ($appStoreUrl !== '' || $googlePlayUrl !== '')
                    <div class="flex min-w-0 flex-col gap-title-desc" data-footer-apps>
                        <p class="sr-only">{{ __('store.footer_app_title') }}</p>
                        <ul role="list" class="grid min-w-0 grid-cols-2 place-items-center gap-3">
                            @if ($appStoreUrl !== '')
                                <li class="flex w-full justify-center">@if ($appStoreUrl === \App\Services\Content\LinkTarget::PLACEHOLDER)<span class="flex aspect-151/40 w-full items-center justify-center" data-app-store><img src="{{ asset('images/store-badges/app-store-'.(in_array($locale, ['tr', 'en', 'de', 'fr', 'nl'], true) ? $locale : 'en').'.svg') }}" alt="{{ __('store.footer_app_store') }}" @if (filled(__('store.footer_app_store'))) title="{{ __('store.footer_app_store') }}" @endif width="151" height="40" class="size-full object-contain" loading="lazy" decoding="async"></span>@else<x-store.link :href="$appStoreUrl" :mark="false" class="tap flex aspect-151/40 w-full items-center justify-center" data-app-store><img src="{{ asset('images/store-badges/app-store-'.(in_array($locale, ['tr', 'en', 'de', 'fr', 'nl'], true) ? $locale : 'en').'.svg') }}" alt="{{ __('store.footer_app_store') }}" @if (filled(__('store.footer_app_store'))) title="{{ __('store.footer_app_store') }}" @endif width="151" height="40" class="size-full object-contain" loading="lazy" decoding="async"></x-store.link>@endif</li>
                            @endif
                            @if ($googlePlayUrl !== '')
                                <li class="flex w-full justify-center">@if ($googlePlayUrl === \App\Services\Content\LinkTarget::PLACEHOLDER)<span class="flex aspect-151/40 w-full items-center justify-center" data-google-play><img src="{{ asset('images/store-badges/google-play-'.(in_array($locale, ['tr', 'en', 'de', 'fr', 'nl'], true) ? $locale : 'en').'.png') }}" alt="{{ __('store.footer_google_play') }}" @if (filled(__('store.footer_google_play'))) title="{{ __('store.footer_google_play') }}" @endif width="135" height="40" class="size-full object-contain" loading="lazy" decoding="async"></span>@else<x-store.link :href="$googlePlayUrl" :mark="false" class="tap flex aspect-151/40 w-full items-center justify-center" data-google-play><img src="{{ asset('images/store-badges/google-play-'.(in_array($locale, ['tr', 'en', 'de', 'fr', 'nl'], true) ? $locale : 'en').'.png') }}" alt="{{ __('store.footer_google_play') }}" @if (filled(__('store.footer_google_play'))) title="{{ __('store.footer_google_play') }}" @endif width="135" height="40" class="size-full object-contain" loading="lazy" decoding="async"></x-store.link>@endif</li>
                            @endif
                        </ul>
                    </div>
                @endif
            </div>
            @if ($columns !== [] || $contactChannels !== [])
                <nav aria-label="{{ __('store.footer_heading') }}" class="grid min-w-0 content-start gap-x-4 gap-y-6 md:gap-x-6 lg:grid-cols-6" data-footer-links>
                    @foreach ($columns as $column)
                        @if ($column['spacer'] ?? false)
                            <div class="hidden lg:block" aria-hidden="true"></div>
                            @continue
                        @endif
                        <div class="flex min-w-0 flex-col gap-title-desc" data-footer-group x-data="footerGroup">
                            <p class="type-card-title flex min-h-11 items-center justify-between gap-2 break-words">
                                @if (($column['url'] ?? null) !== null)
                                    <x-store.link :href="$column['url']" class="">{{ $column['title'] }}</x-store.link>
                                @else
                                    {{ $column['title'] }}
                                @endif
                                <button type="button" hidden x-bind:hidden="false" class="tap inline-flex w-11 shrink-0 items-center justify-center lg:hidden" aria-controls="footer-group-{{ $loop->index }}" aria-expanded="false" x-bind:aria-expanded="open" x-on:click="open = ! open" aria-label="{{ __('store.footer_group_toggle', ['name' => $column['title']]) }}" data-footer-group-toggle><x-store.icon name="chevron-down" size="sm" x-bind:class="open && 'rotate-180'" /></button>
                            </p>
                            <ul role="list" id="footer-group-{{ $loop->index }}" class="flex flex-col" x-bind:class="open ? '' : 'max-lg:hidden'">
                                @foreach ($column['links'] as $link)
                                    <li><x-store.link :href="$link['url']" :target="($link['new_tab'] ?? false) ? '_blank' : null" :rel="($link['external'] ?? false) ? 'noopener' : null" class="footer-link footer-link-arrow hover:text-text-inverse focus-visible:text-text-inverse tap min-h-0 pointer-coarse:min-h-11 py-1.25 inline-flex max-w-full min-w-11 items-center type-caption wrap-anywhere">{{ $link['label'] }}</x-store.link></li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                    @if ($contactChannels !== [])
                        <div class="flex min-w-0 flex-col gap-title-desc lg:col-start-6 lg:row-start-2" data-footer-contact>
                            <p class="type-card-title flex min-h-11 items-center break-words">{{ __('store.footer_contact.title') }}</p>
                            <address class="not-italic">
                                <ul role="list" class="flex flex-col">
                                    @foreach ($contactChannels as $channel)
                                        <li><x-store.link :href="$channel['url']" :mark="false" class="footer-link group hover:text-text-inverse focus-visible:text-text-inverse tap min-h-0 pointer-coarse:min-h-11 py-1.25 flex max-w-full items-start gap-3" data-footer-channel="{{ $channel['key'] }}">
                                            @if ($channel['key'] === 'whatsapp')
                                                <x-store.social-icon network="whatsapp" size="size-4" class="mt-0.5 shrink-0" />
                                            @else
                                                <x-store.icon :name="$channel['icon']" size="sm" class="mt-0.5" />
                                            @endif
                                            @php
                                                $namesChannel = in_array($channel['key'], ['live_chat', 'telegram'], true);
                                                $needsName = in_array($channel['key'], ['phone', 'email'], true);
                                            @endphp
                                            <span class="type-caption wrap-anywhere group-hover:text-text-inverse group-focus-visible:text-text-inverse">
                                                @if ($needsName)<span class="sr-only">{{ __('store.footer_contact.'.$channel['key']) }}: </span>@endif
                                                <bdi dir="ltr">{{ $namesChannel ? __('store.footer_contact.'.$channel['key']) : $channel['value'] }}</bdi>
                                                @if (str_starts_with($channel['url'], 'https://'))<span class="sr-only">({{ __('external_link.opens_outside') }})</span>@endif
                                            </span>
                                        </x-store.link></li>
                                    @endforeach
                                    @if ($contact->address_district !== '' && $contact->address_city !== '')
                                        <li class="py-1.25 flex max-w-full items-start gap-3" data-footer-address>
                                            <x-store.icon name="map-pin" size="sm" class="mt-0.5" />
                                            <span class="type-caption wrap-anywhere">{{ $contact->address_district }} / {{ $contact->address_city }}</span>
                                        </li>
                                    @endif
                                </ul>
                            </address>
                        </div>
                    @endif
                </nav>
            @endif
        </div>
        @if ($showsNewsletter)
            <div class="border-t border-text-inverse/20">
                <div class="container-wide py-stack">
                    @if ($newsletterAnswered)
                        <x-store.newsletter-band :sent="session()->has('newsletter_sent')" :failure="session('newsletter_failure')" :email-error="$newsletterErrors->first('email') ?: null" />
                    @else
                        <livewire:store.newsletter-form defer />
                    @endif
                </div>
            </div>
        @endif
        @if ($regionStrip !== null)
            <div class="border-t border-text-inverse/20">
                <div class="container-wide flex min-w-0 flex-col gap-title-desc py-stack" data-footer-regions>
                    <p class="type-card-title flex min-h-11 items-center break-words">
                        @if ($regionStrip['url'] !== null)
                            <x-store.link :href="$regionStrip['url']" class="">{{ $regionStrip['title'] }}</x-store.link>
                        @else
                            {{ $regionStrip['title'] }}
                        @endif
                    </p>
                    <ul role="list" class="flex min-w-0 flex-wrap gap-x-6">
                        @foreach ($regionStrip['links'] as $link)
                            <li><x-store.link :href="$link['url']" class="footer-link footer-link-arrow hover:text-text-inverse focus-visible:text-text-inverse tap min-h-0 pointer-coarse:min-h-11 py-1.25 inline-flex max-w-full items-center type-caption wrap-anywhere">{{ $link['label'] }}</x-store.link></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    @php $marks = app(\App\Services\Store\PaymentMarks::class)->for($locale); @endphp
        @if ($marks !== [])
            <div class="container-wide pb-6"><x-store.payment-marks :marks="$marks" /></div>
        @endif
        <div class="border-t border-text-inverse/20">
            <div class="container-wide grid min-w-0 gap-title-desc py-stack type-caption break-words footer-bottom lg:items-center" data-footer-bottom>
                <p>{{ __('store.footer_copyright', ['year' => now($general->timezone)->year, 'name' => $legal->company_title ?: $brand]) }}</p>
                <p class="lg:text-center"><x-store.link :href="$general->developer_url" class="tap inline-flex items-center" data-footer-developer>{{ __('store.footer_developer', ['name' => $general->developer_name]) }}</x-store.link></p>
                <div class="flex min-w-0 flex-wrap items-center gap-y-title-desc lg:justify-end">
                    <x-store.link :href="$pages->url('site-map')" class="tap inline-flex items-center">{{ __('layout.sitemap.title') }}</x-store.link>
                    @if ($version !== '')
                        <span aria-hidden="true" class="px-2 font-bold"> · </span><x-store.link :href="$pages->url('version.history')" class="tap inline-flex items-center" data-footer-version>v{{ $version }}</x-store.link>
                    @endif
                @if ($owner !== null)
                        <span aria-hidden="true" class="px-2 font-bold"> · </span>
                    <div class="flex min-w-0 flex-col items-start gap-title-desc" data-footer-owner>
                        <span class="type-caption hidden pointer-coarse:inline">{{ __('store.footer_owner') }}</span>
                        <x-store.tooltip id="footer-owner-hint" :text="__('store.footer_owner')">
                            <x-store.link :href="$owner['url']" :mark="$owner['logo'] === null" class="tap inline-flex items-center type-caption" aria-describedby="footer-owner-hint">
                                @if ($owner['logo'] !== null)
                                    <img src="{{ $owner['logo'] }}" alt="{{ $owner['name'] }}" @if (filled($owner['name'])) title="{{ $owner['name'] }}" @endif width="200" height="40" class="h-6.5 w-auto max-w-full object-contain" loading="lazy" decoding="async">
                                @else
                                    {{ $owner['name'] }}
                                @endif
                        </x-store.link>
                        <x-slot:action>
                            <x-store.link :href="$owner['url']" :mark="false" class="inline-flex items-center gap-1">{{ __('store.footer_owner_visit') }}<x-store.icon name="arrow-top-right-on-square" size="xs" /></x-store.link>
                        </x-slot:action>
                    </x-store.tooltip>
                </div>
            @endif
                </div>
            </div>
        </div>
    </div>
</footer>
