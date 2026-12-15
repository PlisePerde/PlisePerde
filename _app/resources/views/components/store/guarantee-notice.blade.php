@props(['notice' => null])

{{-- The legal guarantee notice the shop uploaded for this language, unaltered. --}}
@if ($notice !== null)
    <figure {{ $attributes->class('max-w-md') }} data-guarantee-notice>
        <img src="{{ $notice['image']->url }}" srcset="{{ $notice['image']->srcset }}" sizes="(min-width: 28rem) 28rem, 100vw" alt="{{ $notice['alt'] }}" @if (filled($notice['alt'])) title="{{ $notice['alt'] }}" @endif width="{{ $notice['image']->width }}" height="{{ $notice['image']->height }}" loading="lazy" decoding="async" class="h-auto w-full">
    </figure>
@endif
