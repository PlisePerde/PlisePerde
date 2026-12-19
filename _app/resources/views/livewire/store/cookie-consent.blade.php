<div id="{{ $inline ? 'cookie-consent-inline' : 'cookie-consent' }}"
     data-version="{{ $version }}"
     data-ttl-days="{{ $ttlDays }}"
     data-inline="{{ $inline ? 1 : 0 }}"
     data-nonce="{{ Vite::cspNonce() }}"
     data-rum-sample="{{ config('analytics.rum.sample_percent') }}"
     data-rum-url="{{ route('rum.store') }}"
     data-banner-click-url="{{ route('banner-click.store') }}"
     data-ga4="{{ $ga4 }}"
     data-gtm="{{ $gtm }}"
     data-pixel="{{ $pixel }}"
     data-ahrefs="{{ $ahrefs }}"
     data-adsense="{{ $adsense }}"
     data-adsense-open="{{ $adsenseOpen ? 1 : 0 }}"
     data-app-agent="{{ $appAgent }}">
    {{-- Hidden until the script finds no stored choice, so it never flashes for a visitor who has answered (ADR-0746). --}}
    <section wire:ignore data-consent-banner hidden role="dialog" aria-modal="false" aria-labelledby="cookie-banner-title{{ $inline ? '-inline' : '' }}" class="fixed inset-x-0 bottom-(--tab-bar-offset) z-(--z-dropdown) max-h-[var(--consent-banner-max-height,50svh)] overflow-y-auto overscroll-contain border-t border-border-subtle bg-surface px-card-compact py-title-desc lg:p-title-desc lg:bottom-4 lg:inset-s-auto lg:inset-e-4 corner-card lg:border">
        <p id="cookie-banner-title{{ $inline ? '-inline' : '' }}" class="type-eyebrow max-sm:sr-only">{{ __('store.cookies.title') }}</p>
        <p class="type-caption sm:mt-title-desc-tight">{{ __('store.cookies.text') }}</p>
        <div class="mt-title-desc consent-choices">
            <x-store.button type="button" variant="secondary" size="sm" class="consent-choice" x-on:click="$wire.rejectAll(window.cookieConsent.id())" data-consent-answer="reject">{{ __('store.cookies.reject_all') }}</x-store.button>
            <x-store.button type="button" variant="secondary" size="sm" class="consent-choice" x-on:click="$wire.acceptAll(window.cookieConsent.id())" data-consent-answer="accept">{{ __('store.cookies.accept_all') }}</x-store.button>
            <x-store.button type="button" variant="secondary" size="sm" class="consent-choice" data-open-cookie-preferences data-consent-answer="manage">{{ __('store.cookies.manage') }}</x-store.button>
        </div>
    </section>

    {{-- The preferences open as a window over a dimmed page; the preferences page prints the same parts in the flow (ADR-0745). --}}
    @php($suffix = $inline ? '-inline' : '')
    <section wire:ignore data-consent-preferences @unless ($inline) hidden @endunless role="dialog" aria-modal="true" aria-labelledby="cookie-preferences-title{{ $suffix }}" @class(['cookie-dialog' => ! $inline, 'break-words hyphens-auto'])>
        <div @class(['cookie-dialog-panel corner-card' => ! $inline, 'min-w-0'])>
            <div @class(['flex min-w-0 items-center justify-between gap-action', 'cookie-dialog-head' => ! $inline])>
                <p id="cookie-preferences-title{{ $suffix }}" tabindex="-1" @class(['type-section-title min-w-0', 'sr-only' => $inline])>{{ __('store.cookies.preferences') }}</p>
                @unless ($inline)
                    <x-store.icon-button icon="x-mark" label="{{ __('store.close') }}" data-close-cookie-preferences />
                @endunless
            </div>
            <div @class(['cookie-dialog-body' => ! $inline, 'min-w-0'])>
                <form id="cookie-preferences-form{{ $suffix }}" @class(['flex min-w-0 flex-col gap-field-gap', 'mt-stack' => $inline]) x-on:submit.prevent="$wire.savePreferences($el.elements.analytics.checked, $el.elements.marketing.checked, window.cookieConsent.id())">
                    <x-store.checkbox name="necessary" id="cookie-necessary{{ $suffix }}" :label="__('store.cookies.categories.necessary')" :description="__('store.cookies.descriptions.necessary')" checked disabled />
                    <x-store.checkbox name="analytics" id="cookie-analytics{{ $suffix }}" :label="__('store.cookies.categories.analytics')" :description="__('store.cookies.descriptions.analytics')" />
                    <x-store.checkbox name="marketing" id="cookie-marketing{{ $suffix }}" :label="__('store.cookies.categories.marketing')" :description="__('store.cookies.descriptions.marketing')" />
                    @if ($inline)
                        <x-store.cookie-actions :form="'cookie-preferences-form'.$suffix" />
                    @endif
                </form>
                <x-store.cookie-register :cookies="$cookies" :folded="! $inline" />
            </div>
            @unless ($inline)
                <div class="cookie-dialog-foot">
                    <x-store.cookie-actions :form="'cookie-preferences-form'.$suffix" />
                </div>
            @endunless
        </div>
    </section>
</div>
