@props(['id' => null, 'variant' => 'default', 'width' => 'page', 'level' => 2, 'title' => null, 'description' => null])

@php
    $variants = [
        'default' => 'bg-surface text-text-body',
        'muted' => 'bg-surface-muted text-text-body',
        'inverse' => 'on-inverse bg-scrim',
        'bordered' => 'border-y border-border bg-surface text-text-body',
    ];
    // "prose" keeps the page gutters and sets a left aligned reading column; "wide" is the page width since 2.0.0.
    $widths = ['page' => 'container-page', 'narrow' => 'container-page max-w-(--container-narrow)', 'prose' => 'container-page', 'wide' => 'container-page', 'full' => 'w-full px-(--spacing-gutter)'];
    $variant = array_key_exists($variant, $variants) ? $variant : 'default';
    $headingTag = 'h'.min(6, max(2, (int) $level));
    $headingId = $id !== null ? $id.'-heading' : null;
    $hasHeading = $title !== null || isset($heading);
@endphp

{{-- A full-width band of the page (design-system.md §8): the band carries the background, the inner box the width. The heading is a prop or the "heading" slot; with an id the band is a named region and a target for in-page links and the skip links. --}}
<section @if ($id !== null) id="{{ $id }}" @endif @if ($hasHeading && $headingId !== null) aria-labelledby="{{ $headingId }}" @endif {{ $attributes->class(['section-space', $variants[$variant]]) }} data-section="{{ $variant }}">
    <div class="{{ $widths[$width] ?? $widths['page'] }}">
        <div @class(['flex min-w-0 flex-col gap-group', 'max-w-(--container-prose)' => $width === 'prose'])>
            @if ($hasHeading)
                <div class="flex max-w-(--container-prose) min-w-0 flex-col gap-title-desc">
                    <{{ $headingTag }} @if ($headingId !== null) id="{{ $headingId }}" @endif class="type-section-title break-words">{{ $heading ?? $title }}</{{ $headingTag }}>
                    @if ($description !== null)
                        <p class="type-description">{{ $description }}</p>
                    @endif
                </div>
            @endif
            {{ $slot }}
        </div>
    </div>
</section>
