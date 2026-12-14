@php
    // The service worker stores this page once and shows it without a network, so nothing here may need the network or the database.
    $contact = app(\App\Services\Errors\ErrorContact::class)->resolve();
    $whatsapp = $contact === null ? null : app(\App\Services\Messaging\WhatsAppChatLink::class)->to($contact['whatsapp_e164'], __('store.pwa.offline_whatsapp_message'));
    // The weekly hours and the shop's time zone ride on the page so a script can say whether the shop is open; no database means no line.
    $hours = rescue(static fn (): array => ['days' => app(\App\Settings\ContactSettings::class)->opening_hours, 'timezone' => app(\App\Settings\GeneralSettings::class)->timezone], null, false);
@endphp
<x-store.standalone-shell :title="__('store.pwa.offline_title')" :heading="__('store.pwa.offline_label')" :with-scripts="true">
    <div class="flex min-w-0 flex-col gap-section pb-section">
        <div class="blueprint relative flex min-w-0 flex-col items-start gap-stack border border-border p-hero">
            <x-store.corner-marks />
            <x-store.state-panel variant="offline" size="page" :level="2" :title="__('store.pwa.offline_title')" :message="__('store.pwa.offline_text')" compact class="w-full" data-offline-panel data-unreachable-title="{{ __('store.pwa.offline_unreachable_title') }}" data-unreachable-text="{{ __('store.pwa.offline_unreachable_text') }}">
                <p role="status" aria-live="polite" class="type-body" data-offline-status data-back-online="{{ __('store.pwa.offline_back_online') }}">{{ __('store.pwa.offline_waiting') }}</p>
                @if ($hours !== null)
                    <p class="type-body font-semibold" data-offline-hours hidden data-hours="{{ json_encode($hours['days'], JSON_THROW_ON_ERROR) }}" data-timezone="{{ $hours['timezone'] }}" data-locale="{{ app()->getLocale() }}" data-open="{{ __('store.pwa.offline_hours_open') }}" data-closed="{{ __('store.pwa.offline_hours_closed') }}" data-today="{{ __('store.hours.today') }}" data-tomorrow="{{ __('store.hours.tomorrow') }}" data-day="{{ __('store.hours.day') }}"></p>
                @endif
                <x-slot:primary>
                    @if ($contact !== null)
                        <x-store.button variant="primary" size="lg" href="tel:{{ $contact['phone_e164'] }}">
                            <x-store.icon name="phone" size="sm" />
                            <span>{{ __('store.pwa.offline_call') }} · {{ $contact['phone_display'] }}</span>
                        </x-store.button>
                        <x-store.button variant="primary" size="lg" href="{{ $whatsapp }}">
                            <x-store.icon name="chat-bubble-left-right" size="sm" />
                            <span>{{ __('store.pwa.offline_whatsapp') }}</span>
                        </x-store.button>
                    @endif
                    <x-store.button type="button" variant="secondary" size="lg" data-retry>
                        <x-store.icon name="arrow-path" size="sm" />
                        <span>{{ __('product_extras.offline_retry') }}</span>
                    </x-store.button>
                </x-slot:primary>
            </x-store.state-panel>
        </div>

        <div class="card-grid grid grid-cols-1 md:grid-cols-2">
            <section class="card-tile flex min-w-0 flex-col gap-title-desc p-card" aria-labelledby="offline-measure">
                <h2 id="offline-measure" class="type-section-title break-words">{{ __('store.pwa.offline_measure_title') }}</h2>
                <ol role="list" class="type-body flex list-decimal flex-col gap-list-item ps-5">
                    @foreach (['width', 'height', 'note'] as $step)
                        <li>{{ __('store.pwa.offline_measure_steps.'.$step) }}</li>
                    @endforeach
                </ol>
            </section>
            <section class="card-tile flex min-w-0 flex-col gap-title-desc p-card" aria-labelledby="offline-safe">
                <h2 id="offline-safe" class="type-section-title break-words">{{ __('store.pwa.offline_safe_title') }}</h2>
                <p class="type-body">{{ __('store.pwa.offline_safe_text') }}</p>
                <div class="flex min-w-0 flex-col gap-title-desc" data-offline-only>
                    <h3 class="type-card-title break-words">{{ __('store.pwa.offline_tips_title') }}</h3>
                    <ul role="list" class="type-body flex list-disc flex-col gap-list-item ps-5">
                        @foreach (['wifi', 'airplane', 'auto'] as $tip)
                            <li>{{ __('store.pwa.offline_tips.'.$tip) }}</li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>
    </div>
</x-store.standalone-shell>
