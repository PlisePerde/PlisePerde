@props(['amount', 'unit' => 'm2', 'showBasis' => false, 'quiet' => false])

@php
    $unit = in_array($unit, ['m2', 'metre', 'piece'], true) ? $unit : 'm2';
    $formatted = app(\App\Services\Store\Shopping\ShoppingFigures::class)->money($amount);
@endphp

{{-- The price of one base unit (square metre, metre or piece) next to the product price of a made-to-measure blind; the visible line is short and the spoken one names the unit in full. --}}
<p {{ $attributes->class('flex flex-col gap-0.5 text-sm text-text-muted') }} data-unit-price="{{ $unit }}">
    @unless ($quiet)
        <span aria-hidden="true" class="tabular-nums">{{ __('shopping.unit_price.line', ['price' => $formatted, 'unit' => __('shopping.unit_price.unit.'.$unit)]) }}</span>
    @endunless
    <span class="sr-only">{{ __('shopping.unit_price.spoken', ['price' => $formatted, 'unit' => __('shopping.unit_price.unit_long.'.$unit)]) }}</span>
    @if ($showBasis)
        <span class="text-xs text-text-subtle" data-unit-price-basis>{{ __('shopping.unit_price.basis') }}</span>
    @endif
</p>
