@php
    $locale = app()->getLocale();
    $format = static fn (int $count): string => \Illuminate\Support\Number::format($count, locale: $locale);
    $measures = array_filter([
        'products' => $scale['products'] === null ? null : $scale['products'] + ['title' => __('store.reviews_ledger.products_title'), 'note' => __('store.reviews_ledger.products_note')],
        'store' => $scale['store'] === null ? null : $scale['store'] + ['title' => __('store.reviews_ledger.store_title'), 'note' => __('store.reviews_ledger.store_note')],
    ]);
@endphp
<x-store.layout :title="$title" :description="$summary" :seo="$seo" :canonical="$canonical" :alternates="$alternates" store-page="store.reviews" :markdown-url="$markdownUrl" page-type="store-reviews" :json-ld="$jsonLd">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :schema="false" :title="$title" :description="$summary" :breadcrumbs="$breadcrumbs" />

    {{-- The scale (spec 109 design.md §3.1): the product reviews and the store reviews, each measured with its own source, and the publication rules beside them (Ticari Reklam Yönetmeliği 28/B(2)). One hairline panel: three cells side by side from lg; on a tablet the two measures share a row over the rules; on a phone each measure is a short row. --}}
    <section class="container-page section-space-bottom min-w-0" aria-labelledby="review-scale-heading" data-review-scale>
        <h2 id="review-scale-heading" class="type-section-title pb-stack">{{ __('store.reviews_ledger.scale_title') }}</h2>
        <div class="grid min-w-0 grid-cols-1 gap-px border border-border-subtle bg-border-subtle md:grid-cols-2 lg:grid-cols-[1fr_1fr_minmax(0,1.35fr)]">
            @foreach ($measures as $kind => $measure)
                @php($average = \App\Services\Reviews\RatingAverage::display($measure['average'], $locale))
                <div class="flex min-w-0 flex-col gap-stack bg-surface p-card lg:p-panel" data-review-measure="{{ $kind }}">
                    <h3 class="type-card-title">{{ $measure['title'] }}</h3>
                    <p class="flex min-w-0 items-center gap-3">
                        <span class="type-display tabular-nums" aria-hidden="true">{{ $average }}</span>
                        <span class="flex min-w-0 flex-col gap-1">
                            <x-store.stars :value="$measure['average']" />
                            <span class="sr-only">{{ __('shopping.rating.average', ['average' => $average]) }}</span>
                            <span class="type-caption tabular-nums">{{ trans_choice('store.reviews.count', $measure['count'], ['count' => $format($measure['count'])]) }}@if ($kind === 'products') · {{ trans_choice('store.reviews_ledger.products_count', $measure['products'], ['count' => $format($measure['products'])]) }}@endif</span>
                        </span>
                    </p>
                    <div class="mt-auto flex min-w-0 flex-col gap-1 border-t border-border-subtle pt-stack">
                        @if ($kind === 'products')
                            <x-store.verified-mark :label="__('store.reviews_ledger.verified_order')" />
                        @else
                            <p class="flex min-w-0 flex-wrap gap-x-3 gap-y-1">
                                @foreach ($measure['sources'] as $source)
                                    @if ($source === null)
                                        <x-store.verified-mark :label="__('store.reviews_ledger.verified_order')" />
                                    @else
                                        <span class="type-caption inline-flex min-w-0 items-center gap-1"><x-store.icon :name="$source === 'google_maps' ? 'map-pin' : 'building-storefront'" size="sm" />{{ __('store.store_reviews.source_'.$source) }}</span>
                                    @endif
                                @endforeach
                            </p>
                        @endif
                        <p class="type-caption">{{ $measure['note'] }}</p>
                    </div>
                </div>
            @endforeach
            <div class="flex min-w-0 flex-col gap-stack bg-surface p-card md:col-span-2 lg:col-span-1 lg:p-panel" id="review-rules" data-review-rules>
                <h3 class="type-card-title inline-flex items-center gap-2"><x-store.icon name="scale" size="sm" />{{ __('store.reviews_ledger.rules_title') }}</h3>
                <ol role="list" class="review-rules grid min-w-0 grid-cols-1 gap-x-group gap-y-2 md:grid-cols-2 lg:grid-cols-1">
                    @foreach ((array) __('store.reviews_ledger.rules') as $rule)
                        <li class="flex min-w-0 gap-2"><span class="type-eyebrow w-6 shrink-0 tabular-nums text-text-muted" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="type-caption min-w-0 text-text-body">{{ $rule }}</span></li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <section class="container-page section-space-bottom min-w-0" aria-labelledby="review-ledger-heading">
        <div class="flex min-w-0 flex-col gap-group">
            <div class="flex min-w-0 flex-col gap-title-desc">
                <h2 id="review-ledger-heading" class="type-section-title">{{ __('store.reviews_ledger.ledger_title') }}</h2>
                <p class="type-description">{{ __('store.reviews_ledger.ledger_intro') }}</p>
            </div>
            <livewire:store.review-ledger-list />
        </div>
    </section>

    @if ($blocks !== [])
        <article class="container-page section-space-bottom min-w-0">
            <x-store.content-blocks :blocks="$blocks" />
        </article>
    @endif

    <x-store.faq :items="$faq" />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
