@props(['validFrom' => null, 'validUntil' => null, 'minimumBasket' => null, 'lowestPrice' => null, 'lowestPriceDays' => null, 'conditions' => [], 'open' => false])

@php
    $figures = app(\App\Services\Store\Shopping\ShoppingFigures::class);
    $window = app(\App\Services\Store\Shopping\PromoWindow::class)->describe($validFrom, $validUntil);
    $days = $lowestPriceDays ?? app(\App\Settings\CatalogSettings::class)->price_history_days;
    $lines = array_values(array_filter([
        $window['text'],
        $minimumBasket === null ? null : __('shopping.promo_terms.minimum_basket', ['amount' => $figures->money($minimumBasket)]),
        $lowestPrice === null ? null : trans_choice('shopping.promo_terms.lowest_price', (int) $days, ['count' => (int) $days, 'amount' => $figures->money($lowestPrice)]),
        ...$conditions,
    ], static fn (?string $line): bool => $line !== null && $line !== ''));
@endphp

{{-- The conditions of a campaign in a native disclosure: validity on the shop's calendar, the minimum basket, the lowest price of the last days (the reference price rule) and any extra condition. A campaign with nothing to say draws nothing. --}}
@if ($lines !== [])
    <details {{ $attributes->class('group type-body border border-border') }} @if ($open) open @endif data-promo-terms data-window="{{ $window['state'] }}">
        <summary class="disclosure-summary tap type-label flex cursor-pointer items-center justify-between gap-action px-card-compact text-text-strong hover:bg-surface-muted focus-visible:focus-ring-inset">
            <span class="min-w-0 break-words">{{ __('shopping.promo_terms.summary') }}</span>
            <x-store.icon name="chevron-down" size="sm" class="group-open:rotate-180 motion-safe:transition-transform" />
        </summary>
        <ul role="list" class="flex flex-col gap-list-item border-t border-border p-card-compact">
            @foreach ($lines as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
    </details>
@endif
