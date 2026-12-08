{{-- Trust line (YRM-32): the shop's own review average with a link to every store review; never structured data (YRM-33). --}}
@php($summary = app(\App\Services\Reviews\StoreReviewService::class)->summary())
@if ($summary !== null)
    <p {{ $attributes->class('type-body flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1') }} data-store-rating>
        <span class="min-w-0 break-words"><span class="font-medium">{{ __('product_reviews.page.store_label') }}:</span> <x-store.icon name="star" size="sm" class="inline-block fill-current align-text-bottom" /> {{ __('product_reviews.page.badge', ['average' => \App\Services\Reviews\RatingAverage::display($summary['average'], app()->getLocale()), 'count' => trans_choice('store.reviews.count', $summary['count'], ['count' => $summary['count']])]) }}</span>
        <x-store.link class="tap inline-flex items-center underline" :href="app(\App\Services\Routing\StorePages::class)->url('store.reviews')">{{ __('product_reviews.page.all') }}</x-store.link>
    </p>
@endif
