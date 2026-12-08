@php
    // The service worker stores this page once and shows it without a network, so nothing here may need the network or the database.
    $contact = app(\App\Services\Errors\ErrorContact::class)->resolve();
@endphp
<x-store.standalone-shell :title="__('store.pwa.offline_title')" :with-scripts="true">
    <div class="flex min-w-0 flex-col gap-section">
        <div class="blueprint relative flex min-w-0 flex-col items-start gap-stack border border-border p-hero">
            <x-store.corner-marks />
            <p class="type-eyebrow">{{ __('store.pwa.offline_label') }}</p>
            <x-store.state-panel variant="offline" size="page" :level="1" :title="__('store.pwa.offline_title')" :message="__('store.pwa.offline_text')" compact class="w-full" data-offline-panel>
                <p role="status" aria-live="polite" class="type-body" data-offline-status data-back-online="{{ __('store.pwa.offline_back_online') }}">{{ __('store.pwa.offline_waiting') }}</p>
                <x-slot:primary>
                    <x-store.button type="button" variant="primary" data-retry>{{ __('product_extras.offline_retry') }}</x-store.button>
                    @if ($contact !== null)
                        <x-store.button variant="secondary" href="tel:{{ $contact['phone_e164'] }}">{{ __('errors.actions.call') }} {{ $contact['phone_display'] }}</x-store.button>
                    @endif
                </x-slot:primary>
            </x-store.state-panel>
        </div>

        <div class="card-grid grid grid-cols-1 md:grid-cols-2">
            <section class="card-tile flex min-w-0 flex-col gap-title-desc p-card" aria-labelledby="offline-tips">
                <h2 id="offline-tips" class="type-section-title break-words">{{ __('store.pwa.offline_tips_title') }}</h2>
                <ul role="list" class="type-body flex list-disc flex-col gap-list-item ps-5">
                    @foreach (['wifi', 'airplane', 'auto'] as $tip)
                        <li>{{ __('store.pwa.offline_tips.'.$tip) }}</li>
                    @endforeach
                </ul>
            </section>
            <section class="card-tile flex min-w-0 flex-col gap-title-desc p-card" aria-labelledby="offline-safe">
                <h2 id="offline-safe" class="type-section-title break-words">{{ __('store.pwa.offline_safe_title') }}</h2>
                <p class="type-body">{{ __('store.pwa.offline_safe_text') }}</p>
                @if ($contact !== null)
                    <p><a href="{{ app(\App\Services\Messaging\WhatsAppChatLink::class)->to($contact['whatsapp_e164']) }}" class="tap inline-flex min-h-11 items-center underline">{{ __('store.pwa.offline_whatsapp') }}</a></p>
                @endif
            </section>
        </div>
    </div>
</x-store.standalone-shell>
