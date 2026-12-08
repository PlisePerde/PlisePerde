{{-- The full wording of the withdrawal exception, once under a list whose lines carry the short mark (line-notes). --}}
@if (in_array(true, array_map(static fn (array $line): bool => (bool) $line['exempt'], $lines), true))
    <p class="type-caption" data-withdrawal-notice>{{ __('store.cart.withdrawal_exempt') }}</p>
@endif
