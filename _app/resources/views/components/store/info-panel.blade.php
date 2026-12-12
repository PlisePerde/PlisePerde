@props(['title', 'variant' => 'neutral', 'icon' => 'information-circle', 'collapsible' => false, 'open' => true, 'level' => 3, 'id' => null])

@php
    $headingTag = 'h'.min(6, max(2, (int) $level));
    $titleId = $id !== null ? $id.'-title' : 'info-panel-'.substr(md5($title), 0, 8);
    $tones = [
        'neutral' => 'border-border bg-surface-muted',
        'highlight' => 'border-action-primary border-s-4 bg-surface',
    ];
    $variant = array_key_exists($variant, $tones) ? $variant : 'neutral';
@endphp

{{-- A callout panel set beside or inside the content: an icon, a title, a body and optional actions. Unlike the alert it is not a message about the page's state, so it is a landmark-free group (not an aside) named by its title; it can fold away when it holds optional detail. --}}
<div role="group" @if ($id !== null) id="{{ $id }}" @endif {{ $attributes->class(['min-w-0 border text-sm', $tones[$variant]]) }} aria-labelledby="{{ $titleId }}" data-info-panel="{{ $variant }}">
    @if ($collapsible)
        <details @if ($open) open @endif class="group/panel">
            <summary class="tap flex cursor-pointer disclosure-summary items-center gap-2 p-card hover:bg-surface-sunken">
                <x-store.icon :name="$icon" size="sm" class="text-link" />
                <{{ $headingTag }} id="{{ $titleId }}" class="type-card-title min-w-0 flex-1 break-words">{{ $title }}</{{ $headingTag }}>
                <x-store.icon name="chevron-down" size="sm" class="accordion-icon group-open/panel:rotate-180" />
            </summary>
            <div class="flex flex-col gap-action px-card pb-card text-text-body break-words">
                {{ $slot }}
                @isset($actions)
                    <div class="flex flex-wrap gap-2" data-info-panel-actions>{{ $actions }}</div>
                @endisset
            </div>
        </details>
    @else
        <div class="flex flex-col gap-action p-card">
            <div class="flex items-start gap-2">
                <x-store.icon :name="$icon" size="sm" class="mt-0.5 text-link" />
                <{{ $headingTag }} id="{{ $titleId }}" class="type-card-title min-w-0 flex-1 break-words">{{ $title }}</{{ $headingTag }}>
            </div>
            <div class="ps-6 text-text-body break-words">{{ $slot }}</div>
            @isset($actions)
                <div class="flex flex-wrap gap-2 ps-6" data-info-panel-actions>{{ $actions }}</div>
            @endisset
        </div>
    @endif
</div>
