@props(['quote', 'author', 'role' => null, 'avatar' => null, 'rating' => null, 'variant' => 'default', 'framed' => true])

@php
    $stars = $rating === null ? null : max(0, min(5, (int) $rating));
    $large = $variant === 'large';
@endphp

{{-- A customer quotation (design-system.md §8): the quote, who said it and, when given, the rating in words as well as stars. --}}
<figure {{ $attributes->class(['flex min-w-0 flex-col gap-stack', 'border border-border bg-surface' => $framed, 'card-tile' => ! $framed, 'p-card' => ! $large, 'p-panel' => $large]) }} data-testimonial="{{ $variant }}">
    @if ($stars !== null)
        <p class="type-data"><span aria-hidden="true">{{ str_repeat('★', $stars) }}{{ str_repeat('☆', 5 - $stars) }}</span><span class="sr-only">{{ __('corporate.rating_of', ['rating' => $stars]) }}</span></p>
    @endif
    <blockquote @class(['min-w-0 break-words', 'type-body text-text-strong' => ! $large, 'type-section-title' => $large])>
        <p>{{ $quote }}</p>
    </blockquote>
    <figcaption class="mt-auto flex items-center gap-3">
        <span aria-hidden="true"><x-store.avatar :name="$author" :src="$avatar" size="md" /></span>
        <span class="flex min-w-0 flex-col">
            <cite class="type-label break-words not-italic text-text-strong">{{ $author }}</cite>
            @if ($role !== null)
                <span class="type-caption">{{ $role }}</span>
            @endif
        </span>
    </figcaption>
</figure>
