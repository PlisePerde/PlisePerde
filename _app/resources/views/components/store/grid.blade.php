@props(['min' => 'md'])

@php
    $min = in_array($min, ['sm', 'md', 'lg'], true) ? $min : 'md';
@endphp

{{-- The grid of product cards: two columns on a phone, one as soon as two readable ones no longer fit, up to five on a wide screen (store/ds2-pages.css). --}}
<ul role="list" {{ $attributes->class('store-grid card-grid grid') }} data-min="{{ $min }}">
    {{ $slot }}
</ul>
