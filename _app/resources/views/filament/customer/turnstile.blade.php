@php
    $verifier = app(\App\Services\Security\TurnstileVerifier::class);
@endphp

@if ($verifier->enabled())
    @php($verifier->markWidgetRendered())
    <div wire:ignore>
        <div
            x-load
            x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('turnstile-field') }}"
            x-data="turnstileField({ siteKey: @js($verifier->siteKey()), scriptUrl: @js(config('security.turnstile.script_url')) })"
            x-on:turnstile-reset.window="reset()"
            role="group"
            aria-label="{{ __('bot_check.label') }}"
        ></div>
    </div>
@endif
