@props(['review', 'replyAuthor' => null])

@php
    $pageLocale = app()->getLocale();
    $bodyId = 'review-'.$review['id'].'-body';
    $photos = array_map(static fn (int $index, string $fileName): array => ['url' => route('review.photo', $fileName), 'alt' => $review['author'].' · '.($index + 1)], array_keys($review['photos']), array_values($review['photos']));
@endphp

{{-- One product review (YRM-01, YRM-11, YRM-13, YRM-26): who wrote it (the name with the verified seal, the date, the language when it is not the page's, the choices of the order line), then what they said (the stars with the figure beside them, the title, the text folded after twelve lines, the edit note, the photos and the shop's reply on a quiet tile). On a wide screen the two parts stand side by side; the text keeps a reading measure. --}}
<article {{ $attributes->class('flex min-w-0 flex-col gap-paragraph xl:grid xl:grid-cols-[var(--sidebar-width)_minmax(0,1fr)] xl:items-start xl:gap-x-group xl:gap-y-0') }} data-product-review>
    <div class="flex min-w-0 flex-col gap-title-desc-tight" data-review-identity>
        <p class="flex min-w-0 flex-wrap items-center gap-1">
            <span class="type-label min-w-0 break-words text-text-strong" data-review-author>{{ $review['author'] }}</span>
            <x-store.verified-mark />
        </p>
        <p class="type-caption">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($review['date']) }}</p>
        @if ($review['locale'] !== $pageLocale)
            <p class="type-caption" data-testid="review-language">{{ __('product_reviews.written_in', ['language' => \App\Services\Localization\LanguageLabel::of($review['locale'], $pageLocale)]) }}</p>
        @endif
        @if ($review['choices'] !== [])
            <x-store.line-choices :choices="$review['choices']" aria-label="{{ __('product_reviews.choices') }}" class="mt-title-desc xl:flex-col xl:gap-y-list-item" data-testid="review-choices" />
        @endif
    </div>
    <div class="flex min-w-0 flex-col gap-paragraph" data-review-content>
        <div class="flex min-w-0 flex-col gap-title-desc">
            <p class="flex items-center gap-2" data-review-stars="{{ $review['rating'] }}">
                <x-store.stars :value="$review['rating']" />
                <span class="type-label tabular-nums text-text-strong" aria-hidden="true">{{ $review['rating'] }}</span>
                <span class="sr-only">{{ __('product_reviews.rating_of', ['rating' => $review['rating']]) }}</span>
            </p>
            @if ($review['title'])
                <h3 class="type-card-title break-words" lang="{{ $review['locale'] }}">{{ $review['title'] }}</h3>
            @endif
            @if ($review['body'] !== null)
                <div x-data="clampText" data-clamp-css x-on:resize.window.debounce.150ms="measure()" class="flex min-w-0 flex-col items-start gap-title-desc-tight">
                    <p id="{{ $bodyId }}" x-ref="text" x-bind:data-expanded="expanded" class="review-body type-prose break-words" lang="{{ $review['locale'] }}">{{ $review['body'] }}</p>
                    <x-store.button variant="link" x-cloak x-show="overflowing" aria-controls="{{ $bodyId }}" x-bind:aria-expanded="expanded" x-on:click="toggle()" x-text="expanded ? {{ \Illuminate\Support\Js::from(__('store.read_less')) }} : {{ \Illuminate\Support\Js::from(__('store.read_more')) }}">{{ __('store.read_more') }}</x-store.button>
                </div>
            @endif
            @if ($review['edited'])
                <x-store.edited-notice />
            @endif
        </div>
        @if ($photos !== [])
            <x-store.lightbox :images="$photos" :label="__('product_reviews.photos_of', ['author' => $review['author']])" variant="strip" />
        @endif
        @if ($review['reply'])
            <div class="card-tile flex min-w-0 flex-col gap-title-desc-tight p-card-compact" data-review-reply>
                <p class="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-1">
                    @if ($replyAuthor)
                        <span class="type-label min-w-0 wrap-anywhere text-text-strong">{{ $replyAuthor }}</span>
                    @endif
                    <span class="type-caption">{{ __('store.store_reviews.reply') }}</span>
                </p>
                <p class="type-body break-words">{{ $review['reply'] }}</p>
            </div>
        @endif
    </div>
</article>
