@props(['name'])

{{-- Keeps the configuration on this device or sends its address by the visitor's own mail program (W-11). --}}
@if (app(\App\Settings\CartSettings::class)->saved_list_enabled)
    <div {{ $attributes->class('flex min-w-0 flex-wrap gap-action') }} x-data="keepConfiguration(@js($name), @js(__('saved.saved')))" data-keep-configuration>
        <x-store.button variant="link" class="tap" x-on:click="keep()">{{ __('saved.keep') }}</x-store.button>
        <x-store.button variant="link" class="tap" x-on:click="mail()">{{ __('saved.mail') }}</x-store.button>
    </div>
@endif
