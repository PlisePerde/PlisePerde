@props(['author' => null, 'source' => null, 'url' => null, 'variant' => 'plain'])

@php
    $variants = [
        'plain' => 'border-s-2 border-border-strong ps-4',
        'pull' => 'type-page-title border-y border-border-strong py-6',
        'boxed' => 'border border-border bg-surface-muted p-card',
    ];
    $hasCredit = $author !== null || $source !== null;
@endphp

{{-- A quotation (design-system.md §8): the text sits in a blockquote, the credit in the figcaption; the cite attribute carries the address of the source. --}}
<figure {{ $attributes->class(['flex min-w-0 flex-col gap-title-desc break-words text-text-strong', $variants[$variant] ?? $variants['plain']]) }} data-blockquote="{{ $variant }}">
    <blockquote @if ($url !== null) cite="{{ $url }}" @endif class="min-w-0">{{ $slot }}</blockquote>
    @if ($hasCredit)
        <figcaption class="text-sm font-normal text-text-muted">
            @if ($author !== null)<span data-quote-author>{{ $author }}</span>@endif
            @if ($source !== null)
                <cite class="not-italic">@if ($author !== null), @endif @if ($url !== null)<x-store.link :href="$url" class="underline underline-offset-2">{{ $source }}</x-store.link>@else{{ $source }}@endif</cite>
            @endif
        </figcaption>
    @endif
</figure>
