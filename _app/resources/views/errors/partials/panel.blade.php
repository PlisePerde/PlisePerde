@php
    $reference = app(\App\Services\Errors\ErrorReference::class)->value();
    $seconds = (int) (($exception ?? null)?->getHeaders()['Retry-After'] ?? config('store.retry_after_seconds'));
    $contact = $code === 500 ? app(\App\Services\Errors\ErrorContact::class)->resolve() : null;
    $unavailable = ($exception ?? null) instanceof \App\Exceptions\Store\TranslationUnavailableException ? $exception : null;
    $defaultLanguageUrl = $code === 404 ? rescue(static fn (): ?string => app(\App\Services\Content\DefaultLanguageVersion::class)->urlFor(request()), null, false) : null;
    $homePath = rescue(static fn (): string => app(\App\Services\Routing\ContentUrl::class)->home(), config('store.home_path'), false);
@endphp
@php
    $variant = match ($code) {
        401, 403 => 'forbidden',
        404, 410 => 'not-found',
        419 => 'session-expired',
        429 => 'rate-limited',
        503 => 'maintenance',
        default => 'error',
    };
    $panelTitle = $unavailable ? __('errors.unavailable.title') : __("errors.$code.title");
    $panelMessage = $unavailable ? __('errors.unavailable.description') : __("errors.$code.description", ['wait' => app(\App\Services\Errors\RetryWait::class)->describe($seconds), 'reference' => $reference]);
@endphp
<div class="blueprint relative flex min-w-0 flex-col items-start gap-stack border border-border p-hero">
    <x-store.corner-marks />
    <p class="type-eyebrow">{{ __('errors.label', ['code' => $code]) }}</p>
    <x-store.state-panel :variant="$variant" size="page" :level="1" :title="$panelTitle" :message="$panelMessage" compact class="w-full" data-error-panel>
    @if ($unavailable)
        <ul role="list" class="flex flex-wrap justify-center gap-2" aria-label="{{ __('store_languages.available_in') }}">
            @foreach ($unavailable->versions as $version)
                <li><a href="{{ $version['url'] }}" hreflang="{{ $version['tag'] }}" lang="{{ $version['tag'] }}" class="tap inline-flex items-center border border-border-strong px-3 type-label hover:bg-surface-muted">{{ $version['name'] }}</a></li>
            @endforeach
        </ul>
    @endif
    <x-slot:primary>
        @php($signInPath = rescue(static fn (): string => app(\App\Services\Routing\CustomerPanelPaths::class)->signIn(), null, false))
        @switch($code)
            @case(401)
                <x-store.button variant="primary" href="{{ $signInPath }}">{{ __('errors.actions.sign_in') }}</x-store.button>
                @break
            @case(403)
                @if (rescue(static fn (): bool => auth()->check(), false, false))
                    <x-store.button variant="primary" href="{{ app(\App\Services\Routing\CustomerPanelPaths::class)->account() }}">{{ __('storefront_states.error_account') }}</x-store.button>
                    {{-- Signing out and in again is the way to another account; it needs the session token, so it is a form. --}}
                    <form method="post" action="{{ route('filament.'.app(\App\Services\Routing\CustomerPanelPaths::class)->panelId().'.auth.logout') }}">
                        @csrf
                        <x-store.button type="submit" variant="secondary">{{ __('storefront_states.error_other_account') }}</x-store.button>
                    </form>
                @elseif ($signInPath !== null)
                    <x-store.button variant="primary" href="{{ $signInPath }}">{{ __('errors.actions.sign_in') }}</x-store.button>
                    <x-store.button variant="secondary" href="{{ $homePath }}">{{ __('errors.actions.home') }}</x-store.button>
                @endif
                @break
            @case(419)
                <x-store.button variant="primary" href="{{ url()->current() }}">{{ __('errors.actions.refresh') }}</x-store.button>
                @if ($signInPath !== null)
                    <x-store.button variant="secondary" href="{{ $signInPath }}">{{ __('errors.actions.sign_in') }}</x-store.button>
                @endif
                @break
            @case(429)
                <x-store.button variant="primary" href="{{ rescue(static fn (): string => url()->previous($homePath), $homePath, false) }}">{{ __('storefront_states.error_go_back') }}</x-store.button>
                <x-store.button variant="secondary" href="{{ $homePath }}">{{ __('errors.actions.home') }}</x-store.button>
                @break
            @case(500)
                <x-store.button variant="primary" href="{{ url()->current() }}">{{ __('errors.actions.retry') }}</x-store.button>
                @break
            @default
                <x-store.button variant="primary" href="{{ $homePath }}">{{ __('errors.actions.home') }}</x-store.button>
        @endswitch
        @if ($defaultLanguageUrl !== null)
            <x-store.button variant="secondary" :href="$defaultLanguageUrl" hreflang="{{ app(\App\Services\Localization\Locales::class)->default()->language_tag }}">{{ __('content_cards.default_language_version', ['language' => app(\App\Services\Localization\Locales::class)->default()->name]) }}</x-store.button>
        @endif
        @if ($contact !== null)
            <x-store.button variant="secondary" href="tel:{{ $contact['phone_e164'] }}">{{ __('errors.actions.call') }} {{ $contact['phone_display'] }}</x-store.button>
            <x-store.button variant="secondary" :href="app(\App\Services\Messaging\WhatsAppChatLink::class)->to($contact['whatsapp_e164'])">{{ __('errors.actions.whatsapp') }}</x-store.button>
        @endif
    </x-slot:primary>
    </x-store.state-panel>
</div>
