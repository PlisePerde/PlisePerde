@props(['columns' => [], 'legalLinks' => []])

@php
    $general = app(\App\Settings\GeneralSettings::class);
    $legal = app(\App\Settings\LegalSettings::class);
    $contact = app(\App\Settings\ContactSettings::class);
    $brand = $general->brand_name;
    $columns = $columns !== [] ? $columns : app(\App\Services\Store\StoreNavigation::class)->footerColumns();
    $legalLinks = $legalLinks !== [] ? $legalLinks : app(\App\Services\Legal\LegalPages::class)->links(app()->getLocale());
    if (app(\App\Settings\ReturnSettings::class)->online_withdrawal_enabled) {
        $legalLinks[] = ['label' => __('withdrawal.button'), 'url' => app(\App\Services\Routing\StorePages::class)->url('order.lookup')];
    }
    $legalLinks[] = ['label' => __('privacy_request.form.title'), 'url' => app(\App\Services\Routing\StorePages::class)->url('privacy.request')];
@endphp

<footer {{ $attributes->class('border-t border-border bg-surface-muted') }}>
    <div class="container-page store-grid grid gap-x-4 gap-y-6 py-section md:grid-cols-4 md:gap-x-8">
        <div class="col-span-full flex min-w-0 flex-col gap-title-desc md:col-span-2 lg:col-span-1">
            <p class="type-section-title break-words"><x-store.brand-mark /></p>
            <p class="type-description">{{ $general->brand_slogan[app()->getLocale()] ?? '' }}</p>
            <ul role="list" class="flex flex-col" data-footer-contact>
                @foreach (app(\App\Services\Store\ShellContact::class)->links() as $link)
                    <li><x-store.link :href="$link['url']" rel="noopener" class="tap inline-flex max-w-full items-center type-body wrap-anywhere hover:text-action-primary"><bdi dir="ltr">{{ $link['label'] }}</bdi></x-store.link></li>
                @endforeach
            </ul>
            @if (app(\App\Settings\AppearanceSettings::class)->footer_hours_enabled && ($hourLines = app(\App\Services\Store\OpeningHoursText::class)->lines(app()->getLocale())) !== [])
                <div class="flex flex-col gap-title-desc" data-footer-hours>
                    <p class="type-eyebrow">{{ __('store.footer_hours') }}</p>
                    <ul role="list" class="py-title-desc type-body wrap-anywhere">
                        @foreach ($hourLines as $hourLine)
                            <li>{{ $hourLine }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($holidayNotice = $contact->holiday_notice[app()->getLocale()] ?? null)
                <p class="type-body">{{ $holidayNotice }}</p>
            @endif
            <x-store.social-links class="gap-x-1" />

        </div>
        @foreach ($columns as $column)
            <nav aria-label="{{ $column['title'] }}" @class(['group-rule col-span-full flex min-w-0 flex-col gap-title-desc', 'md:col-span-2 lg:col-span-3' => count($columns) === 1, 'md:col-span-1' => count($columns) > 1])>
                <p class="type-eyebrow">{{ $column['title'] }}</p>
                <ul role="list" class="footer-links">
                    @foreach ($column['links'] as $link)
                        <li><x-store.link :href="$link['url']" :target="($link['new_tab'] ?? false) ? '_blank' : null" :rel="($link['external'] ?? false) ? 'noopener' : null" class="footer-link tap inline-flex max-w-full min-w-11 items-center type-body wrap-anywhere hover:text-action-primary">{{ $link['label'] }}</x-store.link></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
    </div>
    @if (app(\App\Settings\AppearanceSettings::class)->footer_newsletter_enabled && ($attributes->get('data-no-newsletter') === null))
        <div class="container-page [&:has(section)]:pb-section"><livewire:store.newsletter-form lazy /></div>
    @endif
    @php $marks = app(\App\Services\Store\PaymentMarks::class)->for(app()->getLocale()); @endphp
    @if ($marks !== [])
        <div class="container-page pb-6"><x-store.payment-marks :marks="$marks" /></div>
    @endif
    @php
        $commercial = array_filter([
            __('store.commercial.address') => implode(', ', array_filter([trim($contact->address_street.' '.$contact->address_neighbourhood), trim($contact->address_postal_code.' '.$contact->address_district), $contact->address_city])),
            __('store.commercial.mersis') => $legal->mersis_number,
            __('store.commercial.trade_registry') => $legal->trade_registry_number,
            __('seller.chamber') => $legal->chamber_name[app()->getLocale()] ?? null,
            __('store.commercial.kep') => $legal->kep_address,
            __('eu_obligations.verbis') => $legal->verbis_number,
            __('eu_obligations.eu_representative') => implode(', ', array_filter([$legal->eu_representative_name, $legal->eu_representative_address, $legal->eu_representative_email])),
        ], static fn (?string $value): bool => $value !== null && trim($value) !== '');
    @endphp
    @php $badge = app(\App\Services\Store\EtbisBadge::class)->resolve(); @endphp
    @if ($commercial !== [] || $badge !== null)
        <div class="border-t border-border">
            <div class="container-page flex flex-wrap items-center justify-between gap-4 py-4 type-caption">
                <dl class="flex min-w-0 flex-wrap gap-x-6 gap-y-1">
                    @foreach ($commercial as $label => $value)
                        <div class="flex max-w-full min-w-0 flex-wrap gap-x-1"><dt>{{ $label }}:</dt><dd class="min-w-0 wrap-anywhere">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($badge !== null)
                    <x-store.link :href="$badge['href']" rel="noopener" class="tap inline-flex items-center gap-2 hover:text-action-primary">
                        <img src="{{ $badge['src'] }}" alt="{{ __('store.commercial.etbis_alt') }}" width="{{ $badge['width'] }}" height="{{ $badge['height'] }}" loading="lazy" decoding="async">
                    </x-store.link>
                @endif
            </div>
        </div>
    @endif
    <div class="border-t border-border">
        <div class="container-page flex min-w-0 flex-col gap-title-desc py-stack type-body break-words xl:flex-row xl:items-center xl:justify-between">
            <p>© {{ now($general->timezone)->year }} {{ $legal->company_title ?? $brand }}@if ($legal->tax_office && $legal->tax_number) · {{ __('store.tax_office_line', ['office' => $legal->tax_office, 'number' => $legal->tax_number]) }}@endif</p>
            <ul role="list" class="footer-links footer-links-row min-w-0">
                @foreach ($legalLinks as $link)
                    <li><x-store.link :href="$link['url']" class="footer-link tap inline-flex min-w-11 items-center hover:text-action-primary">{{ $link['label'] }}</x-store.link></li>
                @endforeach
                <li><x-store.link :href="app(\App\Services\Routing\StorePages::class)->url('cookie.preferences')" data-open-cookie-preferences class="footer-link tap inline-flex items-center hover:text-action-primary">{{ __('store.cookies.preferences') }}</x-store.link></li>
            </ul>
            <x-store.region-selector id="region-country-footer" class="lg:hidden" />
            <p class="shrink-0"><x-store.link :href="$general->developer_url" class="tap inline-flex items-center hover:text-action-primary">{{ $general->developer_name }}</x-store.link></p>
        </div>
    </div>
</footer>
