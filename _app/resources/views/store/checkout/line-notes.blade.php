{{-- What a cart or summary line has to say besides its problem: the room, the withdrawal right and a price that moved. --}}
@if ($line['room'] && ($showRoom ?? true))
    <p class="text-text-body" data-line-room>{{ $line['room'] }}</p>
@endif
@if ($line['exempt'] && ($showExempt ?? true))
    <p class="type-caption" data-withdrawal-exempt>{{ __('ds2_checkout.exempt_short') }}</p>
@endif
@if ($line['priceUpdated'])
    <p class="type-caption" data-price-updated>{{ $line['priceUpdated'] }}</p>
@endif
@if ($line['priceChanged'] && ($showChange ?? true))
    <p role="status" class="type-caption" data-price-changed>{{ __('store.cart.price_changed') }}</p>
@endif
