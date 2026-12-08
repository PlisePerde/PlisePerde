@props(['image', 'alt', 'sizes', 'fallback' => false])

@if ($fallback)
    <x-store.image-fallback :alt="$alt">
        <img src="{{ $image->url }}" srcset="{{ $image->srcset }}" sizes="{{ $sizes }}" alt="{{ $alt }}" width="{{ $image->width }}" height="{{ $image->height }}" decoding="async" {{ $attributes }}>
    </x-store.image-fallback>
@else
<img src="{{ $image->url }}" srcset="{{ $image->srcset }}" sizes="{{ $sizes }}" alt="{{ $alt }}" width="{{ $image->width }}" height="{{ $image->height }}" decoding="async" {{ $attributes }}>
@endif
