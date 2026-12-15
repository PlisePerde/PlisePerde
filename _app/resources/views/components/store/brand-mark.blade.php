@props(['logo' => null])

@php
    $general = app(\App\Settings\GeneralSettings::class);
    $logo ??= app(\App\Services\Seo\StoreHead::class)->brandFileUrl($general->logo);
@endphp

{{-- The logo from general.logo; until one is uploaded the brand name stands with the primary square (brief-adaptation row 2). --}}
@if ($logo !== null)
    <img src="{{ $logo }}" alt="{{ $general->brand_name }}" @if (filled($general->brand_name)) title="{{ $general->brand_name }}" @endif width="192" height="32" {{ $attributes->class('h-8 w-auto max-w-48 object-contain') }}>
@else
    <span {{ $attributes->class('flex items-center gap-2') }}><span aria-hidden="true" class="size-3 bg-action-primary"></span>{{ $general->brand_name }}</span>
@endif
