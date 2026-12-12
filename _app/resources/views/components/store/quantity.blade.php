@props(['quantity' => 1, 'max' => null, 'compact' => false, 'itemName' => null, 'decreaseAction' => null, 'increaseAction' => null, 'setAction' => null, 'removeAtOne' => false, 'removeLabel' => null, 'small' => false])

@php
    $max = (int) ($max ?? max(1, app(\App\Settings\PricingSettings::class)->max_quantity));
    // With the item's name the buttons say which line they change.
    $suffix = $itemName === null ? '' : ': '.$itemName;
    $labelId = 'quantity-label-'.substr(md5($itemName.'|'.$attributes->get('wire:key')), 0, 8);
    // On a list line (removeAtOne) the minus at one turns into the remove mark: the decrease action then asks for zero, which takes the line out.
    $removes = $removeAtOne && $quantity <= 1;
    // small: a third less than the 44px control (28px, the field 65% as wide), without the tap class, whose minimum height would hold it at 44px.
    $step = ($small ? 'size-7 touch-manipulation' : 'tap h-11 w-11').' inline-flex min-w-0 items-center justify-center hover:bg-surface-muted active:bg-surface-sunken disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-muted';
    $field = $small ? 'quantity-input quantity-input-compact touch-manipulation' : 'quantity-input tap type-field';
    $iconSize = $small ? 'xs' : 'sm';
    // A line of a list passes its own actions; setAction is the call for a typed number, with :value where the number goes. Without it a
    // field whose buttons call something else stays read only, so a typed number never reaches the wrong method.
    $setAction ??= $decreaseAction === null && $increaseAction === null ? 'changeQuantity(:value - '.(int) $quantity.')' : null;
    // A typed value is brought into 1..max before it is sent, so the field never shows a number the server will not keep.
    $typed = $setAction === null ? null : '$el.value = $el.value < 1 ? 1 : ($el.value - '.$max.' > 0 ? '.$max.' : $el.value - $el.value % 1); $wire.'.str_replace(':value', '$el.value', $setAction);
@endphp

{{-- The one quantity control of the storefront: the server holds the value and enforces 1..pricing.max_quantity. compact hides the visible label in a cart line. --}}
<div {{ $attributes->class('flex max-w-full min-w-0 flex-wrap items-center gap-action') }} role="group" aria-labelledby="{{ $labelId }}" data-quantity>
    <label id="{{ $labelId }}" for="{{ $labelId }}-input" @class(['type-label', 'sr-only' => $compact])>{{ __('store.quantity') }}<span class="sr-only">{{ $suffix }}</span></label>
    <div class="inline-flex max-w-full items-stretch border border-border-strong">
        <button type="button" class="{{ $step }}" aria-label="{{ ($removes ? ($removeLabel ?? __('store.cart.remove')) : __('store.decrease_quantity')).$suffix }}" wire:click="{{ $decreaseAction ?? 'changeQuantity(-1)' }}" @disabled(! $removes && $quantity <= 1) @if ($removes) data-remove-line @endif>
            <x-store.icon :name="$removes ? 'trash' : 'minus'" :size="$iconSize" />
        </button>
        <input id="{{ $labelId }}-input" type="number" inputmode="numeric" min="1" max="{{ $max }}" step="1" value="{{ $quantity }}" autocomplete="off" aria-labelledby="{{ $labelId }}" class="{{ $field }} min-w-0 border-0 border-x border-border-subtle bg-surface p-0 text-center tabular-nums text-text-strong" @if ($typed === null) readonly @else x-data x-on:change="{{ $typed }}" x-on:keydown.enter.prevent="$el.blur()" @endif wire:key="{{ $labelId }}-{{ $quantity }}">
        <button type="button" class="{{ $step }}" aria-label="{{ __('store.increase_quantity').$suffix }}" wire:click="{{ $increaseAction ?? 'changeQuantity(1)' }}" @disabled($quantity >= $max)>
            <x-store.icon name="plus" :size="$iconSize" />
        </button>
    </div>
    <p class="type-caption empty:hidden" aria-live="polite">@if ($quantity >= $max){{ __('storefront_states.quantity_max', ['max' => $max]) }}@endif</p>
</div>
