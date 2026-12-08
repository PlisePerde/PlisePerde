@props(['inStock' => true, 'shippingText' => null])

<p {{ $attributes->class('flex items-center gap-2 text-sm text-text-body') }} aria-live="polite">
    <span aria-hidden="true" @class(['size-2 shrink-0', 'bg-success' => $inStock, 'bg-gray-500' => ! $inStock])></span>
    <span class="min-w-0 wrap-anywhere">{{ $inStock ? __('store.in_stock') : __('store.out_of_stock') }}@if ($shippingText !== null) · {{ $shippingText }}@endif</span>
</p>
