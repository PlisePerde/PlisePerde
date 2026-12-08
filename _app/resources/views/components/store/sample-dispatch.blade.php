{{-- When samples leave the shop, in the visitor's language; written in the panel (G-03). --}}
@php($dispatch = trim((string) (app(\App\Settings\ServiceSettings::class)->sample_dispatch_text[app()->getLocale()] ?? '')))
@if ($dispatch !== '')
    <p {{ $attributes->class('text-sm text-text-body') }} data-sample-dispatch>{{ $dispatch }}</p>
@endif
