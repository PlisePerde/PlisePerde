@props(['title', 'category' => null, 'location' => null, 'year' => null, 'image' => null, 'alt' => '', 'href' => null, 'status' => null, 'level' => 3])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $facts = array_filter([$category, $location, $year]);
@endphp

{{-- A finished or ongoing project: a picture, the title, and the category, place and year on one line. A status, when given, is written as a badge. --}}
<article {{ $attributes->class('card-focus flex min-w-0 flex-col border border-border bg-surface') }} data-project-card>
    @if ($image !== null)
        <x-store.responsive-image :image="$image" :alt="$alt" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" loading="lazy" class="aspect-4/3 w-full border-b border-border object-cover" />
    @else
        <span class="blueprint flex aspect-4/3 w-full items-center justify-center border-b border-border text-text-subtle"><x-store.icon name="photo" size="xl" /></span>
    @endif
    <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight p-card">
        @if ($status !== null)
            <div class="min-w-0 wrap-anywhere"><x-store.badge variant="made-to-measure">{{ $status }}</x-store.badge></div>
        @endif
        <{{ $tag }} class="type-card-title break-words">
            @if ($href !== null)
                <x-store.link :href="$href" class="stretch-link">{{ $title }}</x-store.link>
            @else
                {{ $title }}
            @endif
        </{{ $tag }}>
        @if ($facts !== [])
            <p class="type-caption">{{ implode(' · ', $facts) }}</p>
        @endif
    </div>
</article>
