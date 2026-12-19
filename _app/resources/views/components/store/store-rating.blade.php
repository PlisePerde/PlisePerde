{{-- Trust block (YRM-32): the shop's own review average beside the product reviews' average, one link to every review below them; never structured data (YRM-33). --}}
@php
    $store = app(\App\Services\Reviews\StoreReviewService::class)->summary();
    $products = app(\App\Services\Reviews\ProductReviewHighlights::class)->summary();
    $measures = array_filter([
        'store' => $store === null ? null : ['label' => __('product_reviews.page.store_label'), 'summary' => $store],
        'products' => $products === null ? null : ['label' => __('product_reviews.page.product_label'), 'summary' => $products],
    ]);
@endphp
@if ($measures !== [])
    <div {{ $attributes->class('type-body flex min-w-0 flex-col gap-stack') }} data-store-rating>
        <div class="grid min-w-0 grid-cols-2 grid-rows-[auto_auto_auto] [&>*+*]:border-s [&>*+*]:border-current/20">
            @foreach ($measures as $key => $measure)
                <p class="row-span-3 grid min-w-0 grid-rows-subgrid justify-items-center gap-y-1 px-2 text-center break-words" data-rating-{{ $key }}>
                    <span class="type-label self-end">{{ $measure['label'] }}</span>
                    <span class="flex flex-wrap items-center justify-center gap-x-2">
                        <span class="type-section-title tabular-nums">{{ \App\Services\Reviews\RatingAverage::display($measure['summary']['average'], app()->getLocale()) }}<span class="sr-only"> / 5</span></span>
                        <x-store.stars :value="(float) $measure['summary']['average']" />
                    </span>
                    <span class="type-caption">{{ trans_choice('store.reviews.count', $measure['summary']['count'], ['count' => $measure['summary']['count']]) }}</span>
                </p>
            @endforeach
        </div>
        <x-store.link class="tap inline-flex items-center justify-center gap-1 border-t border-current/20 pt-stack text-center" icon="arrow-right" icon-position="end" :href="app(\App\Services\Routing\StorePages::class)->url('store.reviews')">{{ __('product_reviews.page.all') }}</x-store.link>
    </div>
@endif
