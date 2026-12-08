@php($locale = app()->getLocale())
<div class="flex min-w-0 flex-col gap-group" data-store-reviews>
    @if ($summary === null)
        <p class="type-description">{{ __('product_reviews.page.empty') }}</p>
    @else
        <p class="type-body"><strong>{{ \App\Services\Reviews\RatingAverage::display($summary['average'], $locale) }}</strong> / 5 · {{ trans_choice('store.reviews.count', $summary['count'], ['count' => $summary['count']]) }}</p>
        <ul class="card-grid grid grid-cols-1 md:grid-cols-3">
            @foreach ($reviews as $review)
                <li class="card-tile flex min-w-0 flex-col gap-title-desc p-card" wire:key="store-review-{{ $loop->index }}">
                    <x-store.store-review-card :review="$review" />
                </li>
            @endforeach
        </ul>
        @if ($hasMore)
            <div><x-store.button type="button" variant="secondary" wire:click="showMore" wire:loading.attr="disabled">{{ __('product_reviews.more') }}</x-store.button></div>
        @endif
    @endif
</div>
