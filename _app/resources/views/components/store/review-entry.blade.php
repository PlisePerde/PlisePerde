@props(['entry'])

@php
    $locale = app()->getLocale();
    $clock = app(\App\Services\Localization\ShopClock::class);
    $isProduct = $entry['kind'] === 'product';
    // A product review and a review written on this site both hang on a delivered order (YRM-01, YRM-31); a review copied from the
    // shop's map profile or left by its owner says where it comes from instead, and never wears the seal.
    $verified = $isProduct || $entry['source'] === null;
    $bodyId = 'ledger-'.$entry['key'].'-body';
@endphp

{{-- One line of the review ledger (spec 109 design.md §3.2). In the margin: what it is, when, who wrote it with the order seal or the source. Beside it: the stars with the figure, the title, the text (folded after seven lines, whole without a script), the product it is about with what the buyer chose, and the shop's reply. Only the product row is a link. On a phone the margin goes on top. --}}
<article {{ $attributes->class('review-entry grid min-w-0 grid-cols-1 gap-stack bg-surface p-card md:grid-cols-[12rem_minmax(0,1fr)] md:gap-x-group lg:grid-cols-[14rem_minmax(0,1fr)] lg:p-panel') }} data-review-entry="{{ $entry['kind'] }}">
    {{-- Who and when: the ledger's margin. --}}
    <header class="flex min-w-0 flex-col gap-stack md:border-e md:border-border-subtle md:pe-group">
        <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-group gap-y-1 md:flex-col md:items-start md:gap-1">
            <p class="type-eyebrow text-text-muted">{{ __($isProduct ? 'store.reviews_ledger.kind_product' : 'store.reviews_ledger.kind_store') }}</p>
            <time class="type-caption tabular-nums" datetime="{{ $clock->machineDate($entry['date']) }}">{{ $clock->displayDate($entry['date']) }}</time>
        </div>
        <div class="flex min-w-0 flex-col gap-2">
            <p class="flex min-w-0 items-center gap-3">
                <x-store.avatar :name="$entry['author']" size="sm" />
                <cite class="type-label min-w-0 break-words not-italic text-text-strong" data-review-author>{{ $entry['author'] }}</cite>
            </p>
            <p class="flex min-w-0 flex-col gap-0.5">
                @if ($verified)
                    <x-store.verified-mark :label="__('store.reviews_ledger.verified_order')" />
                @else
                    <span class="type-caption inline-flex min-w-0 items-center gap-1" data-review-source="{{ $entry['source'] }}"><x-store.icon :name="$entry['source'] === 'google_maps' ? 'map-pin' : 'building-storefront'" size="sm" />{{ __('store.store_reviews.source_'.$entry['source']) }}</span>
                @endif
                @if ($entry['locale'] !== $locale)
                    <span class="type-caption">{{ __('product_reviews.written_in', ['language' => \App\Services\Localization\LanguageLabel::of($entry['locale'], $locale)]) }}</span>
                @endif
            </p>
        </div>
    </header>

    {{-- What they said, then what it is about and the shop's reply. --}}
    <div class="flex min-w-0 flex-col gap-stack">
        <div class="flex min-w-0 flex-col gap-title-desc">
            <p class="flex items-center gap-2" data-review-stars="{{ $entry['rating'] }}">
                <x-store.stars :value="$entry['rating']" />
                <span class="type-label tabular-nums text-text-strong" aria-hidden="true">{{ $entry['rating'] }}</span>
                <span class="sr-only">{{ __('product_reviews.rating_of', ['rating' => $entry['rating']]) }}</span>
            </p>
            @if ($entry['title'] !== null)
                <h4 class="type-card-title break-words" lang="{{ $entry['locale'] }}">{{ $entry['title'] }}</h4>
            @endif
            @if ($entry['body'] !== null)
                <div x-data="clampText" data-clamp-css x-on:resize.window.debounce.150ms="measure()" class="flex min-w-0 flex-col items-start gap-title-desc-tight">
                    <p id="{{ $bodyId }}" x-ref="text" x-bind:data-expanded="expanded" class="review-entry-body type-prose break-words" lang="{{ $entry['locale'] }}">{{ $entry['body'] }}</p>
                    <x-store.button variant="link" x-cloak x-show="overflowing" aria-controls="{{ $bodyId }}" x-bind:aria-expanded="expanded" x-on:click="toggle()" x-text="expanded ? {{ \Illuminate\Support\Js::from(__('store.read_less')) }} : {{ \Illuminate\Support\Js::from(__('store.read_more')) }}">{{ __('store.read_more') }}</x-store.button>
                </div>
            @endif
            @if ($entry['edited'])
                <x-store.edited-notice />
            @endif
        </div>

        @if ($isProduct && $entry['path'] !== null)
            <x-store.link :href="$entry['path']" class="group/product flex min-w-0 items-center gap-3 border-t border-border-subtle pt-stack md:max-w-xl" data-review-product>
                @if ($entry['image'] !== null)
                    <img src="{{ $entry['image']->thumb }}" srcset="{{ $entry['image']->srcset }}" sizes="48px" alt="" width="48" height="48" loading="lazy" decoding="async" class="size-12 shrink-0 border border-border-subtle object-cover">
                @else
                    <span class="size-12 shrink-0 border border-border-subtle bg-surface-sunken" aria-hidden="true"></span>
                @endif
                <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <span class="type-caption">{{ __('store.reviews_ledger.reviewed_product') }}</span>
                    <span class="type-label break-words text-text-strong">{{ $entry['product'] }}</span>
                    @if ($entry['choices'] !== [])
                        <span class="type-caption break-words" data-review-choices>{{ implode(' · ', $entry['choices']) }}</span>
                    @endif
                </span>
                <span class="grid size-8 shrink-0 place-items-center border border-border-strong group-hover/product:bg-surface-inverse group-hover/product:text-text-inverse" aria-hidden="true"><x-store.icon name="arrow-right" size="sm" class="rtl:rotate-180" /></span>
            </x-store.link>
        @endif

        @if ($entry['reply'] !== null)
            <div class="flex min-w-0 flex-col gap-title-desc-tight border-s-2 border-border-emphasis ps-card" data-review-reply>
                <p class="type-label text-text-strong">{{ __('store.store_reviews.reply') }}</p>
                <p class="type-body break-words">{{ $entry['reply'] }}</p>
            </div>
        @endif
    </div>
</article>
