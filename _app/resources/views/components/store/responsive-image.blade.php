@props(['image', 'alt', 'sizes', 'fallback' => false])

@php
    // The hover text: the title written for the picture in the library, otherwise its alt text; a decorative picture (empty alt) gets none.
    $tooltip = $attributes->get('title') ?? (($image->title ?? '') !== '' ? $image->title : $alt);
    $attributes = $attributes->except('title');
@endphp

@if ($fallback)
    <x-store.image-fallback :alt="$alt">
        <img src="{{ $image->url }}" srcset="{{ $image->srcset }}" sizes="{{ $sizes }}" alt="{{ $alt }}" @if (filled($tooltip)) title="{{ $tooltip }}" @endif width="{{ $image->width }}" height="{{ $image->height }}" decoding="async" {{ $attributes }}>
    </x-store.image-fallback>
@else
<img src="{{ $image->url }}" srcset="{{ $image->srcset }}" sizes="{{ $sizes }}" alt="{{ $alt }}" @if (filled($tooltip)) title="{{ $tooltip }}" @endif width="{{ $image->width }}" height="{{ $image->height }}" decoding="async" {{ $attributes }}>
@endif
