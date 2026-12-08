@props(['options' => null])

@php
    $options ??= app(\App\Services\Localization\LocaleSuggestions::class)->attribute(app()->getLocale());
    // Only the languages this page exists in: the offer never leads anywhere else (spec 065).
    $offered = array_filter(app(\App\Services\Store\LanguageSwitcher::class)->links(), static fn (array $link): bool => $link['url'] !== null && ! $link['current']);
@endphp

@if ($options !== '[]')
    <aside data-locale-suggestion hidden data-nosnippet data-options="{{ $options }}" data-targets="{{ json_encode(array_column($offered, 'url', 'code'), JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT | JSON_THROW_ON_ERROR) }}" data-storage-key="{{ config('locale_suggestion.storage_key') }}" data-bot-pattern="{{ config('locale_suggestion.bot_pattern') }}" aria-label="{{ __('locale_suggestion.label') }}" {{ $attributes->class('fixed inset-x-0 top-(--locale-suggestion-top,var(--spacing-app-bar)) z-(--z-dropdown) locale-offer corner-card border-b border-border bg-surface shadow-overlay lg:inset-x-auto lg:top-auto lg:bottom-4 lg:start-4 lg:w-96 lg:border') }}>
        {{-- A named head (flag, name of the offer, close) over one sentence and one full-width way there. --}}
        <div class="locale-offer-head">
            <span class="flex shrink-0">
                @foreach ($offered as $link)
                    <x-store.flag :tag="$link['tag']" data-locale-suggestion-picture="{{ $link['code'] }}" hidden />
                @endforeach
            </span>
            <p data-locale-suggestion-title class="type-eyebrow min-w-0 flex-1 wrap-anywhere"></p>
            <button type="button" data-locale-suggestion-close class="tap inline-flex size-11 shrink-0 items-center justify-center text-text-body hover:bg-surface-sunken active:bg-surface-sunken" aria-label="{{ __('store.close') }}"><x-store.icon name="x-mark" /></button>
        </div>
        <div class="flex min-w-0 flex-col gap-title-desc px-card-compact py-title-desc low:max-lg:gap-1 low:max-lg:py-1 lg:py-card-compact">
            <p data-locale-suggestion-text class="type-body min-w-0 wrap-anywhere text-text-strong"></p>
            <template data-locale-suggestion-slot><a data-locale-suggestion-link class="tap store-button store-button-primary store-button-sm w-full min-w-0 text-sm wrap-anywhere"></a></template>
        </div>
    </aside>
@endif
