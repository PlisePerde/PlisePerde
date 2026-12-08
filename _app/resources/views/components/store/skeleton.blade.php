@props(['variant' => 'line'])

@if ($variant === 'product-card')
    <span aria-hidden="true" data-skeleton="product-card" {{ $attributes->class('block') }}>
        <span class="block aspect-square w-full bg-surface-sunken motion-safe:animate-pulse"></span>
        <span class="flex flex-col gap-title-desc-tight py-card-compact">
            <span class="block h-4 w-1/3 bg-surface-sunken motion-safe:animate-pulse"></span>
            <span class="block h-5 w-4/5 bg-surface-sunken motion-safe:animate-pulse"></span>
            <span class="block h-5 w-1/2 bg-surface-sunken motion-safe:animate-pulse"></span>
        </span>
    </span>
@else
    <span aria-hidden="true" data-skeleton="{{ $variant }}" {{ $attributes->class([
        'block bg-surface-sunken motion-safe:animate-pulse',
        'h-4 w-full' => $variant === 'line',
        'aspect-square w-full' => $variant === 'media',
        'h-72 w-full' => $variant === 'card',
    ]) }}></span>
@endif
