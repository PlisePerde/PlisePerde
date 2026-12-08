@props(['network', 'size' => 'size-5'])

@php($drawn = in_array($network, ['facebook', 'instagram', 'youtube', 'pinterest', 'linkedin', 'whatsapp', 'tiktok', 'x'], true))

{{-- The network's own glyph from one cached file (ADR-0746); an address without a glyph (e-mail, a copied link) gets a globe. --}}
@if ($drawn)
    <span aria-hidden="true" data-network="{{ $network }}" {{ $attributes->class(['social-glyph', $size]) }}></span>
@else
    <svg {{ $attributes->class([$size, 'shrink-0'])->merge(['viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.5', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true', 'focusable' => 'false']) }}><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/></svg>
@endif
