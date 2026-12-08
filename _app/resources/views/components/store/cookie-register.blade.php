@props(['folded' => false, 'cookies' => config('cookies.cookies'), 'storage' => config('cookies.storage'), 'durations' => app(\App\Services\Consent\CookieDurationLabel::class)])

@php
    $heading = fn (string $key): string => (string) __('store.cookies.table.'.$key);
    $columns = fn (array $keys): array => array_combine($keys, array_map($heading, $keys));
    $cookieRows = array_map(fn (array $cookie): array => [
        'name' => $cookie['name'],
        'category' => __('store.cookies.categories.'.$cookie['category']),
        'provider' => $cookie['provider'],
        'purpose' => __('store.cookies.purposes.'.$cookie['purpose']),
        'duration' => $durations->for($cookie['duration']),
    ], $cookies);
    $storageRows = array_map(fn (array $entry): array => [
        'key' => $entry['key'],
        'type' => __('store.cookies.types.'.$entry['type']),
        'purpose' => __('store.cookies.purposes.'.$entry['purpose']),
        'duration' => $durations->for($entry['duration']),
    ], $storage);
    $additional = app(\App\Services\Consent\AdditionalCookies::class)->for(app()->getLocale());
    $cookieColumns = $columns(['name', 'category', 'provider', 'purpose', 'duration']);
    $additionalColumns = $columns(['name', 'provider', 'purpose', 'duration']);
    $storageColumns = $columns(['key', 'type', 'purpose', 'duration']);
@endphp

{{-- The page lists every table open; the dialog folds them, so the choice stays in view (ADR-0745). --}}
<x-store.cookie-table :folded="$folded" :title="__('store.cookies.cookies_title')">
    <x-store.data-table class="caption-hidden mt-title-desc" :caption="__('store.cookies.cookies_title')" :columns="$cookieColumns" :rows="$cookieRows" :tabular="['name']" />
</x-store.cookie-table>

@if ($additional !== [])
    <x-store.cookie-table :folded="$folded" :title="__('store.cookies.additional_title')" data-additional-cookies>
        <x-store.data-table class="caption-hidden mt-title-desc" :caption="__('store.cookies.additional_title')" :columns="$additionalColumns" :rows="$additional" />
    </x-store.cookie-table>
@endif

<x-store.cookie-table :folded="$folded" :title="__('store.cookies.storage_title')">
    <p class="type-description mt-title-desc">{{ __('store.cookies.storage_text') }}</p>
    <x-store.data-table class="caption-hidden mt-title-desc" :caption="__('store.cookies.storage_title')" :columns="$storageColumns" :rows="$storageRows" />
</x-store.cookie-table>
