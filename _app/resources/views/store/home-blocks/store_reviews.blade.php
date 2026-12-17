@php
    $headingId = 'store-reviews-heading'.($number === '' ? '' : '-'.$number);
    $locale = app()->getLocale();
    $clock = app(\App\Services\Localization\ShopClock::class);
    $columns = array_filter([
        'store' => $block['store'] === null ? null : $block['store'] + ['title' => $block['title'] ?? __('store.store_reviews.title'), 'id' => $headingId],
        'products' => $block['products'] === null ? null : $block['products'] + ['title' => $block['products_title'] ?? __('store.home.product_reviews_title'), 'id' => $headingId.'-products'],
    ]);
    $rotator = ['interval' => config()->integer('media.carousel_interval_ms'), 'labels' => ['pause' => __('media.pause_autoplay'), 'start' => __('media.start_autoplay')]];
    $pad = static fn (int $value): string => str_pad((string) $value, 2, '0', STR_PAD_LEFT);
@endphp
{{-- "İki Ses" (spec 087 design.md, "Ana sayfa değerlendirmeler bölümü"): the shop's reviews and the reviews of its products side by side in one hairline panel. Each column gives its rating as a measure, one review as a quotation and, across from the rating, a time line in the model row's drawing language whose current segment fills while the review is shown and turns to the next when full. The time line stands across from the rating. From lg the columns share two rows, so headings, ratings and quotations meet on one line. A side without a review is left out and the other takes the width. --}}
<div class="section-space-top min-w-0" data-home-store-reviews>
    <div @class(['grid min-w-0 grid-cols-1 gap-px border border-border-subtle bg-border-subtle', 'lg:grid-cols-2 lg:grid-rows-[auto_1fr]' => count($columns) === 2])>
        @foreach ($columns as $kind => $column)
            @php($total = count($column['reviews']))
            <section @class(['flex min-w-0 flex-col gap-group bg-surface p-card lg:p-panel', 'lg:row-span-2 lg:grid lg:grid-rows-subgrid' => count($columns) === 2]) aria-labelledby="{{ $column['id'] }}" x-data="reviewRotator(@js($rotator))" x-bind:data-running="running ? 'true' : null" x-on:mouseenter="hold" x-on:mouseleave="release" x-on:focusin="hold" x-on:focusout="release" data-review-rotator data-home-reviews="{{ $kind }}">
                <header class="flex min-w-0 flex-col gap-stack border-b border-border-subtle pb-group">
                    <div class="flex min-h-11 min-w-0 flex-wrap items-center justify-between gap-x-group gap-y-1">
                        <h2 id="{{ $column['id'] }}" class="type-section-title min-w-0 break-words">{{ $column['title'] }}</h2>
                        @if (($column['all'] ?? null) !== null)
                            <x-store.link :href="$column['all']" class="tap group/all type-label inline-flex min-w-0 items-center gap-1 text-text-strong" data-home-cta="store-reviews-all"><span class="underline decoration-border-strong underline-offset-4 transition-colors duration-150 group-hover/all:decoration-text-strong">{{ __('product_reviews.page.all') }}</span><x-store.icon name="arrow-right" size="sm" class="transition-transform duration-150 group-hover/all:translate-x-0.5 rtl:rotate-180" /></x-store.link>
                        @endif
                    </div>
                    {{-- The measure and the time line on one row: the rating at the start, the line that turns the reviews across from it; on a phone the line goes under the rating. --}}
                    <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-group gap-y-2">
                        @if ($column['summary'] !== null)
                            @php($average = \App\Services\Reviews\RatingAverage::display($column['summary']['average'], $locale))
                            <p class="flex shrink-0 items-center gap-3" data-home-reviews-score>
                                <span class="type-display tabular-nums" aria-hidden="true">{{ $average }}</span>
                                <span class="flex min-w-0 flex-col gap-1">
                                    <x-store.stars :value="$column['summary']['average']" />
                                    <span class="sr-only">{{ __('shopping.rating.average', ['average' => $average]) }}</span>
                                    <span class="type-caption">{{ trans_choice('store.reviews.count', $column['summary']['count'], ['count' => \Illuminate\Support\Number::format($column['summary']['count'], locale: $locale)]) }}</span>
                                </span>
                            </p>
                        @endif
                        @if ($total > 1)
                            <div role="group" aria-label="{{ __('media.slides_nav') }}" class="flex w-full min-w-0 items-center gap-3 sm:w-auto sm:flex-1" x-cloak data-rotator-controls>
                                <p aria-hidden="true" class="type-eyebrow w-14 shrink-0 tabular-nums"><span x-text="counter">{{ $pad(1) }}</span> / {{ $pad($total) }}</p>
                                <ul role="list" class="flex min-w-0 flex-1 gap-1">
                                    @for ($i = 0; $i < $total; $i++)
                                        <li class="flex-1">
                                            <button type="button" class="group/seg flex h-11 w-full items-center" aria-label="{{ __('media.go_to_slide', ['number' => $i + 1]) }}" @if ($i === 0) aria-current="true" @endif x-bind:aria-current="markFor({{ $i }})" x-bind:data-done="{{ $i }} < index ? 'true' : null" x-on:click="go({{ $i }})" data-rotator-segment>
                                                <span class="relative block h-0.5 w-full overflow-hidden bg-border-strong transition-colors duration-150 group-hover/seg:bg-text-muted"><span class="absolute inset-0 bg-text-strong" x-on:animationend="filled({{ $i }})" data-rotator-fill></span></span>
                                            </button>
                                        </li>
                                    @endfor
                                </ul>
                                <div class="flex shrink-0">
                                    <button type="button" class="tap group/arrow grid size-11 place-items-center" aria-label="{{ __('media.pause_autoplay') }}" x-bind:aria-label="toggleLabel" x-on:click="toggle" data-rotator-pause>
                                        <span class="grid size-8 place-items-center transition-colors duration-150 group-hover/arrow:bg-surface-inverse group-hover/arrow:text-text-inverse">
                                            <x-store.icon name="pause" size="sm" x-show="! stopped" />
                                            <x-store.icon name="play" size="sm" x-show="stopped" x-cloak />
                                        </span>
                                    </button>
                                    @foreach (['previous' => 'chevron-left', 'next' => 'chevron-right'] as $step => $icon)
                                        <button type="button" class="tap group/arrow grid size-11 place-items-center" aria-label="{{ __('media.'.$step.'_slide') }}" x-on:click="{{ $step }}">
                                            <span class="grid size-8 place-items-center border border-border-strong transition-colors duration-150 group-hover/arrow:bg-surface-inverse group-hover/arrow:text-text-inverse"><x-store.icon :name="$icon" size="sm" class="rtl:rotate-180" /></span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </header>
                <div x-ref="track" x-on:scroll.debounce.100ms="scrolled" x-on:keydown="key" x-bind:aria-live="live" tabindex="0" role="group" aria-roledescription="{{ __('media.carousel_role') }}" aria-label="{{ $column['title'] }}" class="relative flex min-w-0 gap-group overflow-x-auto focus-visible:focus-ring-inset" data-rotator-track>
                    @foreach ($column['reviews'] as $review)
                        <figure role="group" aria-roledescription="{{ __('media.slide_role') }}" aria-label="{{ __('media.slide_position', ['current' => $loop->iteration, 'total' => $total]) }}" class="m-0 flex min-w-0 flex-col gap-stack" data-home-review="{{ $kind }}">
                            <p class="flex items-center gap-2">
                                <x-store.stars :value="$review['rating']" />
                                <span class="type-label tabular-nums text-text-strong" aria-hidden="true">{{ $review['rating'] }}</span>
                                <span class="sr-only">{{ __('product_reviews.rating_of', ['rating' => $review['rating']]) }}</span>
                            </p>
                            <blockquote class="flex min-w-0 flex-col gap-title-desc" lang="{{ $review['locale'] }}">
                                @if ($kind === 'products')
                                    @if ($review['title'] !== null)
                                        <h3 class="type-page-title line-clamp-2 break-words">{{ $review['title'] }}</h3>
                                    @endif
                                    @if ($review['body'] !== null)
                                        <p class="type-prose line-clamp-3 break-words">{{ $review['body'] }}</p>
                                    @endif
                                @elseif ($review['body'] !== null)
                                    <p class="type-page-title line-clamp-4 break-words">{{ $review['body'] }}</p>
                                @endif
                            </blockquote>
                            <figcaption class="flex min-w-0 flex-col gap-stack">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-store.avatar :name="$review['author']" size="md" />
                                    <span class="flex min-w-0 flex-col gap-0.5">
                                        <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5">
                                            <cite class="type-label break-words not-italic text-text-strong">{{ $review['author'] }}</cite>
                                            @if ($kind === 'products')
                                                <x-store.verified-mark />
                                            @endif
                                        </span>
                                        <span class="type-caption"><time datetime="{{ $clock->machineDate($review['date']) }}">{{ $clock->displayDate($review['date']) }}</time>@if (in_array($review['source'] ?? null, ['google_maps', 'owner'], true)) · {{ __('store.store_reviews.source_'.$review['source']) }}@endif</span>
                                        @if ($review['locale'] !== $locale)
                                            <span class="type-caption">{{ __('product_reviews.written_in', ['language' => \App\Services\Localization\LanguageLabel::of($review['locale'], $locale)]) }}</span>
                                        @endif
                                    </span>
                                </div>
                                @if ($kind === 'products')
                                    <x-store.link :href="$review['path']" class="tap group/product flex min-w-0 items-center gap-3 border-t border-border-subtle pt-stack" data-home-cta="product-review-product">
                                        @if ($review['image'] !== null)
                                            <img src="{{ $review['image']->thumb }}" srcset="{{ $review['image']->srcset }}" sizes="48px" alt="" width="48" height="48" loading="lazy" decoding="async" class="size-12 shrink-0 border border-border-subtle object-cover">
                                        @endif
                                        <span class="flex min-w-0 flex-1 flex-col">
                                            <span class="type-caption">{{ __('store.offers.view') }}</span>
                                            <span class="type-label break-words text-text-strong underline decoration-transparent underline-offset-4 transition-colors duration-150 group-hover/product:decoration-text-strong">{{ $review['product'] }}</span>
                                        </span>
                                        <span class="grid size-8 shrink-0 place-items-center border border-border-strong transition-colors duration-150 group-hover/product:bg-surface-inverse group-hover/product:text-text-inverse" aria-hidden="true"><x-store.icon name="arrow-right" size="sm" class="rtl:rotate-180" /></span>
                                    </x-store.link>
                                @endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
