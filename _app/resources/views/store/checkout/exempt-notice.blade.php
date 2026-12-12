{{-- The full wording of the withdrawal exception, once under the list. --}}
@if (in_array(true, array_map(static fn (array $line): bool => (bool) $line['exempt'], $lines), true))
    <p class="type-caption" data-withdrawal-notice>{{ __('store.cart.withdrawal_exempt') }}</p>
@endif
