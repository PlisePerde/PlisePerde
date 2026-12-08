@props(['title', 'eyebrow' => null, 'lead' => null, 'level' => 1, 'primary' => null, 'secondary' => null, 'image' => null, 'alt' => '', 'variant' => 'plain', 'mediaSide' => 'end', 'size' => 'md', 'align' => 'start', 'marked' => false, 'id' => null])

@php
    $headingId = $id ?? 'hero-'.substr(md5($title), 0, 8);
    $paddings = ['sm' => 'py-stack', 'md' => 'py-hero', 'lg' => 'py-section'];
    $background = $variant === 'background';
    $split = $variant === 'split' && $image !== null;
    // A media slot (a campaign picture or video) takes the second column; without one no empty column is drawn.
    $framed = isset($media) && ! $media->isEmpty();
    $centered = $align === 'center' && ! $split && ! $framed;
    $mediaClasses = 'h-auto w-full border border-border object-cover'.($mediaSide === 'start' ? ' md:order-first' : '');
    $frame = [
        'plain' => 'blueprint border border-border',
        'split' => 'border border-border bg-surface',
        'background' => 'on-inverse isolate overflow-hidden bg-surface-inverse text-text-inverse',
    ];
    $hasActions = isset($actions) && ! $actions->isEmpty();
@endphp

{{-- The top of a page (design-system.md §8): an eyebrow, one heading, a lead and up to two calls to action (or the "actions" slot); the picture sits beside the text, behind it, or in the "media" slot. marked adds the corner marks and the square before the eyebrow. --}}
<section aria-labelledby="{{ $headingId }}" {{ $attributes->class([
    'relative min-w-0',
    'grid border border-border lg:grid-cols-2' => $framed,
    'px-hero '.($frame[$variant] ?? $frame['plain']).' '.($paddings[$size] ?? $paddings['md']) => ! $framed,
    'grid items-center gap-group md:grid-cols-2' => $split && ! $framed,
]) }} data-hero="{{ $variant }}" data-hero-size="{{ $size }}">
    @if ($marked)
        <x-store.corner-marks />
    @endif
    @if ($background && $image !== null)
        <x-store.responsive-image :image="$image" alt="" sizes="100vw" class="absolute inset-0 -z-10 size-full object-cover" />
        <div class="absolute inset-0 -z-10 bg-surface-inverse/60" aria-hidden="true"></div>
    @endif
    <div @class(['flex min-w-0 max-w-full flex-col gap-stack', 'max-w-2xl' => ! $framed, 'mx-auto items-center text-center' => $centered, 'blueprint justify-center p-hero lg:border-e lg:border-border' => $framed])>
        <div @class(['flex min-w-0 max-w-full flex-col gap-title-desc', 'items-center' => $centered])>
            @if ($eyebrow !== null)
                <p class="type-eyebrow flex min-w-0 items-center gap-2">@if ($marked)<span aria-hidden="true" class="block size-2 shrink-0 bg-action-primary"></span>@endif<span class="min-w-0">{{ $eyebrow }}</span></p>
            @endif
            <{{ $level === 1 ? 'h1' : 'h2' }} id="{{ $headingId }}" class="{{ $level === 1 ? 'type-display' : 'type-page-title' }} max-w-full break-words">{{ $title }}</{{ $level === 1 ? 'h1' : 'h2' }}>
            @if ($lead !== null)
                <p class="type-description max-w-prose">{{ $lead }}</p>
            @endif
        </div>
        @if ($hasActions || $primary !== null || $secondary !== null)
            <div @class(['flex min-w-0 flex-wrap gap-action', 'justify-center' => $centered])>
                @if ($hasActions)
                    {{ $actions }}
                @else
                    @if ($primary !== null)
                        <x-store.button :href="$primary['href']" variant="primary">{{ $primary['label'] }}</x-store.button>
                    @endif
                    @if ($secondary !== null)
                        <x-store.button :href="$secondary['href']" :variant="$background ? 'ghost-inverse' : 'secondary'">{{ $secondary['label'] }}</x-store.button>
                    @endif
                @endif
            </div>
        @endif
        {{ $slot }}
    </div>
    @if ($framed)
        <div class="blueprint-lg grid min-h-48 min-w-0 place-items-center">{{ $media }}</div>
    @elseif ($split)
        <x-store.responsive-image :image="$image" :alt="$alt" sizes="(min-width: 768px) 50vw, 100vw" :class="$mediaClasses" />
    @endif
</section>
