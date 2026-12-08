@props(['variant' => 'new'])

@php
    $variants = [
        'new' => 'bg-(color:--badge-new-bg) text-(color:--badge-new-fg)',
        'sale' => 'bg-(color:--badge-sale-bg) text-(color:--badge-sale-fg)',
        'cart-discount' => 'bg-(color:--badge-discount-bg) text-(color:--badge-discount-fg)',
        'made-to-measure' => 'border border-(color:--badge-measure-border) bg-(color:--badge-measure-bg) text-(color:--badge-measure-fg)',
        'sold-out' => 'border border-border-subtle bg-surface text-text-strong',
    ];
@endphp

<span {{ $attributes->class(['type-eyebrow inline-flex max-w-full wrap-anywhere items-center px-2 py-1', $variants[$variant] ?? $variants['new']]) }}>{{ $slot }}</span>
