@php
    $verifier = app(\App\Services\Security\TurnstileVerifier::class);
@endphp

@if ($verifier->enabled())
    @php($verifier->markWidgetRendered())
    <div {{ $attributes->class('flex min-w-0 flex-col gap-title-desc') }} wire:ignore>
        <div x-data="turnstileWidget(@js($verifier->siteKey()), @js(config('security.turnstile.script_url')))" x-on:turnstile-reset.window="reset()" role="group" aria-label="{{ __('bot_check.label') }}"></div>
    </div>
@endif
@error('turnstileToken')
    <p role="alert" class="type-body break-words text-danger"><span class="sr-only">{{ __('store.error_prefix') }}</span> {{ $message }}</p>
@enderror
