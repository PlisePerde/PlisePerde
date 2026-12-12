@php($locale = app()->getLocale())
<div class="flex min-w-0 flex-col gap-stack" data-product-reviews>
    @if ($summary !== null)
        <div class="flex min-w-0 flex-col gap-stack sm:flex-row sm:items-center sm:gap-10">
            <p class="type-body" data-testid="rating-summary">
                <strong>{{ \App\Services\Reviews\RatingAverage::display($summary['average'], $locale) }}</strong> / 5 · {{ trans_choice('store.reviews.count', $summary['count'], ['count' => $summary['count']]) }}
            </p>
            <x-store.rating-distribution :counts="$summary['distribution']" class="max-w-sm flex-1" data-testid="rating-distribution" />
        </div>
    @endif

    <div class="flex min-w-0 flex-wrap items-end gap-stack">
        <x-store.field name="review-sort" :label="__('product_reviews.sort.label')">
            <x-store.select name="review-sort" wire:model.live="sort" data-testid="review-sort">
                @foreach ($sorts as $option)
                    <option value="{{ $option->value }}">{{ __('product_reviews.sort.'.$option->value) }}</option>
                @endforeach
            </x-store.select>
        </x-store.field>
        @if ($withPhotos > 0)
            @if ($photosOnly)
                <x-store.link :href="$allUrl" class="tap type-label inline-flex min-h-11 items-center underline" data-testid="review-photo-filter" aria-current="true">{{ __('store.reviews.all') }}</x-store.link>
            @else
                <x-store.link :href="$photosUrl" class="tap type-label inline-flex min-h-11 items-center underline" data-testid="review-photo-filter">{{ __('store.reviews.with_photos', ['count' => $withPhotos]) }}</x-store.link>
            @endif
        @endif
    </div>

    <ul class="flex min-w-0 flex-col gap-stack">
        @foreach ($reviews as $review)
            <li class="flex min-w-0 flex-col gap-title-desc border border-border p-card" wire:key="review-{{ $review['id'] }}" data-testid="review">
                <p class="type-caption flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1"><span class="inline-flex gap-0.5 text-text-strong" aria-hidden="true" data-review-stars="{{ $review['rating'] }}">@for ($star = 1; $star <= 5; $star++)<x-store.icon name="star" size="sm" :class="$star <= $review['rating'] ? 'fill-current' : 'text-text-muted'" />@endfor</span><span class="sr-only">{{ __('product_reviews.rating_of', ['rating' => $review['rating']]) }}</span><span class="min-w-0 break-words">{{ $review['author'] }} · {{ app(\App\Services\Localization\ShopClock::class)->displayDate($review['date']) }} · {{ __('store.reviews.verified') }}</span></p>
                @if ($review['locale'] !== $locale)
                    <p class="type-caption" data-testid="review-language">{{ __('product_reviews.written_in', ['language' => \App\Services\Localization\LanguageLabel::of($review['locale'], $locale)]) }}</p>
                @endif
                @if ($review['title'])
                    <h3 class="type-card-title break-words" lang="{{ $review['locale'] }}">{{ $review['title'] }}</h3>
                @endif
                @if ($review['body'] !== null)
                    <p class="type-body break-words" lang="{{ $review['locale'] }}">{{ $review['body'] }}</p>
                @endif
                @if ($review['edited'])
                    <x-store.edited-notice />
                @endif
                @if ($review['choices'] !== [])
                    <ul class="type-caption flex flex-wrap gap-x-4" aria-label="{{ __('product_reviews.choices') }}" data-testid="review-choices">
                        @foreach ($review['choices'] as $choice)
                            <li>{{ $choice }}</li>
                        @endforeach
                    </ul>
                @endif
                @if ($review['photos'] !== [])
                    @php($photos = array_map(static fn (int $index, string $fileName): array => ['url' => route('review.photo', $fileName), 'alt' => $review['author'].' · '.($index + 1)], array_keys($review['photos']), array_values($review['photos'])))
                    @php($photosLabel = __('product_reviews.photos_of', ['author' => $review['author']]))
                    <x-store.lightbox :images="$photos" :label="$photosLabel" class="max-w-sm" />
                @endif
                @if ($review['reply'])
                    <p class="type-body border-s border-border-subtle ps-3 break-words"><strong>{{ $brandName }}:</strong> {{ $review['reply'] }}</p>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($hasMore)
        <div><x-store.button type="button" variant="secondary" wire:click="showMore" wire:loading.attr="disabled" data-testid="reviews-more">{{ __('product_reviews.more') }}</x-store.button></div>
    @endif
</div>
