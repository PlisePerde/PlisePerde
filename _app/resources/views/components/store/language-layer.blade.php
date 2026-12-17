@props(['alternates' => []])

@php
    $languages = app(\App\Services\Store\LanguageSwitcher::class)->links($alternates);
    $currencies = app(\App\Services\Regions\CurrencyChoices::class)->options();
    $regions = app(\App\Services\Regions\RegionChoices::class);
    $countries = $regions->options();
    $missing = array_values(array_filter($languages, static fn (array $link): bool => $link['url'] === null));
    $liveNames = count($languages) > 1 ? app(\App\Services\Store\Language\LanguageTargets::class)->liveQueryNames(request()) : null;
@endphp

{{-- What the language, currency and country controls of a page share, drawn once per page outside any drawer or header: the phone's bottom sheet, the "show all" window (spec 099), one notice per language this page does not exist in, and the query names of a page that rewrites its own address. --}}
@if (count($languages) > 1 || $currencies !== [] || $countries !== [])
    <x-store.bottom-sheet name="store-locale" :title="__('language_menu.title')" data-locale-sheet>
        <div class="-mx-card -my-2 flex flex-col">
            <x-store.language-links :links="$languages" class="pb-2" />
            <x-store.currency-choices :choices="$currencies" class="border-t border-border pb-2" />
            <x-store.country-choices :choices="$regions->featured()" class="border-t border-border pb-2" />
            <button type="button" class="tap locale-row locale-all-button" aria-haspopup="dialog" data-locale-all>
                <span class="min-w-0 flex-1">{{ __('language_menu.show_all') }}</span>
                <x-store.icon name="chevron-right" size="sm" />
            </button>
        </div>
    </x-store.bottom-sheet>
    {{-- The window repeats the sheet's languages and currencies (the script copies them in as it opens) and asks for the full country list then, so no page carries a second copy of either. --}}
    <x-store.dialog name="store-locale-all" :title="__('language_menu.title')" size="xl" data-locale-dialog>
        <div class="locale-all -mx-card -my-2">
            <div class="locale-all-side" data-locale-all-side></div>
            @if ($countries !== [])
                <livewire:store.country-list />
            @endif
        </div>
    </x-store.dialog>
@endif

@foreach ($missing as $link)
    <div id="language-notice-{{ $link['code'] }}" popover role="dialog" aria-labelledby="language-notice-{{ $link['code'] }}-title" aria-describedby="language-notice-{{ $link['code'] }}-text" lang="{{ $link['tag'] }}" class="language-notice" data-nosnippet data-language-notice>
        <x-store.flag :tag="$link['tag']" class="col-start-1 row-start-1" />
        <p id="language-notice-{{ $link['code'] }}-title" class="type-card-title col-start-2 row-start-1 min-w-0 wrap-anywhere">{{ __('language_menu.missing_title', [], $link['code']) }}</p>
        <p id="language-notice-{{ $link['code'] }}-text" class="type-description col-start-2 min-w-0 wrap-anywhere">{{ __('language_menu.missing_text', [], $link['code']) }}</p>
        <x-store.button variant="secondary" class="col-start-2 justify-self-start" popovertarget="language-notice-{{ $link['code'] }}" popovertargetaction="hide" autofocus>{{ __('language_menu.missing_close', [], $link['code']) }}</x-store.button>
    </div>
@endforeach

@if ($liveNames !== null)
    <span hidden data-language-live="{{ json_encode($liveNames, JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT | JSON_THROW_ON_ERROR) }}"></span>
@endif
