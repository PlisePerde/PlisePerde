@props(['alternates' => [], 'id' => 'locale-menu-panel', 'variant' => 'dropdown'])

@php
    $languages = app(\App\Services\Store\LanguageSwitcher::class)->links($alternates);
    $currencies = app(\App\Services\Regions\CurrencyChoices::class)->options();
    $language = collect($languages)->firstWhere('current', true);
    $currency = collect($currencies)->firstWhere('current', true);
    $isSheet = $variant === 'sheet';
@endphp

@if (count($languages) > 1 || $currencies !== [])
    {{-- One control for the language and the currency prices are shown in; the button names both so the choice is visible at a glance. A wide screen opens a menu under it, a phone the bottom sheet of x-store.language-layer. --}}
    <div {{ $attributes->class('relative') }} @if (! $isSheet) x-data="{ open: false }" x-on:keydown.escape="if (open) { open = false; $refs.toggle.focus() }" x-on:click.outside="open = false" @endif data-locale-menu>
        <button type="button" @class(['tap inline-flex min-h-11 max-w-full items-center gap-2 text-text-body hover:text-text-strong', 'w-full border border-border px-4' => $isSheet]) @if ($isSheet) aria-haspopup="dialog" data-locale-open @else x-ref="toggle" aria-expanded="false" aria-controls="{{ $id }}" x-bind:aria-expanded="open" x-on:click="open = ! open" @endif>
            <span class="sr-only">{{ __('language_menu.title') }}:</span>
            @if ($language !== null)
                <x-store.flag :tag="$language['tag']" />
                <span lang="{{ $language['tag'] }}" class="min-w-0 wrap-anywhere">{{ $language['name'] }}</span>
            @endif
            @if ($currency !== null)
                <span aria-hidden="true">·</span>
                <bdi dir="ltr">{{ $currency['symbol'] }} {{ $currency['code'] }}</bdi>
            @endif
            <x-store.icon name="chevron-down" size="size-4" @class(['ms-auto' => $isSheet]) />
        </button>
        @if (! $isSheet)
            <div id="{{ $id }}" class="locale-dropdown" x-show="open" x-cloak>
                <x-store.language-links :links="$languages" class="pb-2" />
                <x-store.currency-choices :choices="$currencies" class="border-t border-border pb-2" />
            </div>
        @endif
    </div>
@endif
