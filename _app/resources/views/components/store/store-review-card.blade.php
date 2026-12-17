@props(['review'])

@php($locale = app()->getLocale())
<div {{ $attributes->class('flex min-w-0 flex-col gap-title-desc-tight') }} data-store-review>
    <span class="type-caption flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
        <span class="inline-flex gap-0.5 text-text-strong" aria-hidden="true">@for ($star = 1; $star <= 5; $star++)<x-store.icon name="star" size="sm" :class="$star <= $review['rating'] ? 'fill-current' : 'text-text-muted'" />@endfor</span>
        <span class="sr-only">{{ __('product_reviews.rating_of', ['rating' => $review['rating']]) }}</span>
        <span class="min-w-0 break-words">{{ $review['author'] }} · <time datetime="{{ app(\App\Services\Localization\ShopClock::class)->machineDate($review['date']) }}">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($review['date']) }}</time></span>
        @if (in_array($review['source'] ?? null, ['google_maps', 'owner'], true))
            <span class="text-text-muted" data-store-review-source="{{ $review['source'] }}">· {{ __('store.store_reviews.source_'.$review['source']) }}</span>
        @endif
    </span>
    @if ($review['locale'] !== $locale)
        <span class="type-caption">{{ __('product_reviews.written_in', ['language' => \App\Services\Localization\LanguageLabel::of($review['locale'], $locale)]) }}</span>
    @endif
    @if ($review['body'])
        <p class="type-body break-words" lang="{{ $review['locale'] }}">{{ $review['body'] }}</p>
    @endif
    @if ($review['edited'] ?? false)
        <x-store.edited-notice />
    @endif
    @if ($review['reply'] ?? null)
        <div class="flex min-w-0 flex-col gap-title-desc-tight border-s border-border-subtle ps-3" data-shop-reply>
            <span class="type-label text-text-strong">{{ __('store.store_reviews.reply') }}</span>
            <p class="type-body break-words">{{ $review['reply'] }}</p>
        </div>
    @endif
</div>
