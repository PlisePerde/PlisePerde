@php
    $general = app(\App\Settings\GeneralSettings::class);
    $storeHead = app(\App\Services\Seo\StoreHead::class);
@endphp
{{-- What makes the account pages part of the installed app (spec 076, ADR-0767). --}}
<meta name="theme-color" content="{{ app(\App\Services\Appearance\BrandColour::class)->primary() }}">
<x-store.apple-meta :title="$general->brand_name" />
<link rel="manifest" href="{{ $storeHead->manifestUrl(app()->getLocale()) }}">
@if ($appleTouchIcon = $storeHead->appleTouchIconUrl())
    <link rel="apple-touch-icon" href="{{ $appleTouchIcon }}">
@endif
