@props(['name' => null, 'url' => null, 'card' => null, 'inStock' => true, 'layout' => 'grid', 'price' => null, 'compareAt' => null, 'fromPrice' => false, 'size' => null, 'image' => null, 'badge' => null, 'badgeVariant' => 'new', 'notifyUrl' => null, 'productId' => null, 'rating' => null, 'ratingCount' => 0, 'publicId' => null, 'priority' => false, 'extras' => [], 'compare' => false, 'loading' => false])

@php
    // card hands the whole card over as one array keyed like the props; what it holds wins over the single props.
    $data = $card === null ? [] : (array) $card;

    foreach (['name', 'url', 'price', 'compareAt', 'fromPrice', 'size', 'image', 'badge', 'badgeVariant', 'notifyUrl', 'productId', 'rating', 'ratingCount', 'publicId', 'priority', 'extras', 'compare', 'inStock'] as $field) {
        if (array_key_exists($field, $data)) {
            ${$field} = $data[$field];
        }
    }

    // The card lists of the services call the product's key id.
    $productId ??= $data['id'] ?? null;

    if (! $loading && ($name === null || $url === null)) {
        throw new \InvalidArgumentException('x-store.product-card needs a name and a url, as props or inside card.');
    }

    // Only a sold-out product has a "tell me when it is back" address, so the state is shown even if the caller forgot to say it.
    $inStock = $inStock && $notifyUrl === null;
    $extras ??= [];
    $listed = $layout === 'list';

    // A signed-in group member sees their own price, labelled (B2B-18); guests and cached pages keep the retail one (B2B-19).
    $memberPrice = $loading || $productId === null ? null : app(\App\Services\Pricing\MemberStartingPrice::class)->for((int) $productId);

    if ($memberPrice !== null) {
        $price = $memberPrice;
        $compareAt = null;
        $badge = $badgeVariant === 'sale' ? null : $badge;
    }

    // The last words of a name (the product kind: "Pleated Blind") stand on their own line under the rest, so every card reads alike.
    // The number of such words is a language setting; 0 keeps the name whole.
    $nameHead = null;
    $nameTail = null;

    if (! $loading) {
        $tailWords = (int) trans('store.card_name_tail_words');
        $nameWords = explode(' ', (string) $name);

        if ($tailWords > 0 && count($nameWords) > $tailWords) {
            $nameHead = implode(' ', array_slice($nameWords, 0, -$tailWords));
            $nameTail = implode(' ', array_slice($nameWords, -$tailWords));
        }
    }

    $splitsName = $nameTail !== null;

    // A card carries one badge: sold out says more than any offer.
    if (! $inStock) {
        $badge = __('store.out_of_stock');
        $badgeVariant = 'sold-out';
    } elseif ($badge === null && $compareAt !== null) {
        $badge = __('product_extras.sale_badge');
        $badgeVariant = 'sale';
    }
@endphp

{{-- One anatomy for every product card (spec 087): the picture with its tools, at most one badge and, under the pointer, the two buttons; under it the name and the price in a box, then rating and colours. The corner marks and the filled price show under the pointer or the keyboard focus. --}}
@if ($loading)
    <div {{ $attributes->class('product-card h-full') }} aria-busy="true" data-loading data-product-card>
        <x-store.skeleton variant="product-card" />
        <span class="sr-only">{{ __('ds2_commerce.card_loading') }}</span>
    </div>
@else
    <div {{ $attributes->class(['product-card group relative flex h-full min-w-0', 'flex-col' => ! $listed, 'flex-row' => $listed]) }} @if ($publicId !== null) data-item="{{ $publicId }}" @endif @if (! $inStock) data-sold-out @endif @if ($listed) data-layout="list" @endif data-product-card>
        <x-store.corner-marks class="[&_.corner-mark]:border-text-strong opacity-0 motion-safe:transition-opacity motion-safe:duration-300 group-hover:opacity-100 group-focus-within:opacity-100" />
        <div @class(['product-card-media relative block', 'w-2/5 max-w-48 shrink-0 self-start' => $listed])>
            {{-- The name and the price lead to the same page, so this picture link stays out of the tab order and the reading order. --}}
            <x-store.link :href="$url" class="block" tabindex="-1" aria-hidden="true">
                <span class="blueprint-lg relative block aspect-square overflow-hidden">
                    @if ($image !== null)
                        <x-store.responsive-image :image="$image" :alt="$image->alt !== '' ? $image->alt : $name" sizes="(min-width: 1280px) 20vw, (min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw" :loading="$priority ? null : 'lazy'" :fetchpriority="$priority ? 'high' : null" class="{{ $inStock ? 'size-full object-cover' : 'state-muted size-full object-cover' }}" />
                        @if (($extras['secondImage'] ?? null) !== null)
                            {{-- Only where a pointer can hover; a phone keeps the first picture and never loads this one. --}}
                            <picture aria-hidden="true">
                                <source media="(hover: hover) and (min-width: 1024px)" srcset="{{ $extras['secondImage'] }}">
                                <img src="data:image/gif;base64,R0lGODlhAQABAAAAACwAAAAAAQABAAA=" alt="" width="1" height="1" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover opacity-0 group-hover:opacity-100" data-second-picture>
                            </picture>
                        @endif
                    @endif
                    @if ($badge !== null)
                        <x-store.badge :variant="$badgeVariant" class="absolute top-2 inset-s-2 max-w-3/4 wrap-anywhere">{{ $badge }}</x-store.badge>
                    @endif
                </span>
            </x-store.link>
            @if ($publicId !== null)
                {{-- Outside the card links, never nested in them (accessibility.md product card). --}}
                <div class="product-card-tools" data-card-actions>
                    <button type="button" data-favorite-toggle data-product="{{ $publicId }}" aria-pressed="false" class="product-card-tool aria-pressed:text-action-primary">
                        <x-store.icon name="heart" />
                        <span class="sr-only" data-favorite-label="off">{{ __('storefront_states.favorite_add', ['name' => $name]) }}</span>
                        <span class="sr-only" data-favorite-label="on" hidden>{{ __('storefront_states.favorite_remove', ['name' => $name]) }}</span>
                    </button>
                    @if ($compare)
                        {{-- The page that sets this also carries the quick view panel and the comparison bar (spec 063). --}}
                        <x-store.compare-toggle :id="$publicId" :name="$name" :url="$url" :icon-only="true" />
                    @endif
                </div>
            @endif
            @if ($inStock)
                {{-- Slides up under a pointer or the keyboard focus. "Add to cart" lands on the product with the width box focused and selected (measure-focus.js); the quick view needs the panel of the compare pages. --}}
                <div class="product-card-actions">
                    <div @class(['grid border-t border-border', 'grid-cols-2' => $compare && $publicId !== null, 'grid-cols-1' => ! ($compare && $publicId !== null)])>
                        <x-store.link :href="$url.'#widthInput'" class="product-card-action product-card-action-primary">{{ __('store.cart.add') }}</x-store.link>
                        @if ($compare && $publicId !== null)
                            <button type="button" aria-haspopup="dialog" x-data x-on:click="$dispatch('quick-view', { product: $el.dataset.quickViewOpen, trigger: $el })" data-quick-view-open="{{ $publicId }}" class="product-card-action product-card-action-secondary">{{ __('commerce.quick_view.label') }}</button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
        <div @class(['product-card-body flex min-w-0 flex-1 flex-col gap-title-desc p-card-compact'])>
            <div class="product-card-row flex min-w-0 items-center justify-between gap-3">
                <x-store.link :href="$url" class="product-card-name type-card-title min-w-0 break-words hyphens-auto hover:underline" title="{{ $name }}">@if ($splitsName){{ $nameHead }}<br>{{ $nameTail }}@else{{ $name }}@endif</x-store.link>
                @if ($price !== null)
                    <x-store.link :href="$url" class="product-card-price">
                        <x-store.price :amount="$price" :compare-at="$compareAt" :starting-from="$fromPrice && $size === null" />
                    </x-store.link>
                @endif
            </div>
            @if ($rating !== null && $ratingCount > 0)
                <span class="type-caption flex flex-wrap items-center gap-1" data-card-rating>
                    <x-store.icon name="star" size="xs" class="fill-current text-text-strong" />
                    <span class="sr-only">{{ __('product_reviews.card.average') }}</span>
                    <span class="text-text-strong">{{ \App\Services\Reviews\RatingAverage::display($rating, app()->getLocale()) }}</span>
                    <span>({{ trans_choice('store.reviews.count', $ratingCount, ['count' => $ratingCount]) }})</span>
                </span>
            @endif
            @if (($extras['colours'] ?? []) !== [])
                <span class="flex flex-wrap items-center gap-1" data-card-colours>
                    <span class="sr-only">{{ trans_choice('store.card_colours', count($extras['colours']) + $extras['moreColours'], ['count' => count($extras['colours']) + $extras['moreColours']]) }}</span>
                    @foreach ($extras['colours'] as $colour)
                        <svg aria-hidden="true" viewBox="0 0 4 4" class="icon-sm border border-border-subtle"><rect width="4" height="4" fill="{{ $colour }}" /></svg>
                    @endforeach
                    @if ($extras['moreColours'] > 0)
                        <span aria-hidden="true" class="type-caption">+{{ $extras['moreColours'] }}</span>
                    @endif
                </span>
            @endif
            @if ($memberPrice !== null)
                <span class="type-eyebrow" data-dealer-price>{{ __('store.cart.dealer_price') }}</span>
            @endif
            @if ($notifyUrl !== null)
                <x-store.link :href="$notifyUrl" class="tap type-label flex min-w-0 items-center break-words underline">{{ __('store.stock_alert.card_link') }}</x-store.link>
            @endif
        </div>
        {{ $slot }}
    </div>
@endif
