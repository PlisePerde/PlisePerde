@props(['title', 'level' => 2, 'role' => 'section', 'eyebrow' => null, 'description' => null, 'align' => 'start', 'id' => null])

@php
    $roles = ['display' => 'type-display', 'page' => 'type-page-title', 'section' => 'type-section-title', 'card' => 'type-card-title'];
    $role = array_key_exists($role, $roles) ? $role : 'section';
    $headingTag = 'h'.min(6, max(1, (int) $level));
    $centred = $align === 'center';
    $hasActions = isset($actions) && ! $actions->isEmpty();
@endphp

{{-- The one heading block (spec 064): eyebrow, heading and description with the same spacing everywhere. role picks the look, level the heading element; the actions slot sits beside the text and wraps under it when there is no room. --}}
<div {{ $attributes->class(['flex min-w-0 flex-wrap gap-x-group gap-y-action', 'items-end justify-between' => ! $centred, 'flex-col items-center text-center' => $centred]) }} data-title-block="{{ $role }}">
    <div @class(['flex min-w-0 max-w-full flex-col', 'gap-title-desc-tight' => $role === 'card', 'gap-title-desc' => $role !== 'card', 'items-center' => $centred])>
        <div @class(['flex min-w-0 max-w-full flex-col gap-eyebrow-title', 'items-center' => $centred])>
            @if (filled($eyebrow))
                <p class="type-eyebrow">{{ $eyebrow }}</p>
            @endif
            <{{ $headingTag }} @if ($id !== null) id="{{ $id }}" @endif class="{{ $roles[$role] }} max-w-full break-words">{{ $title }}</{{ $headingTag }}>
        </div>
        @if (filled($description))
            <p class="type-description max-w-prose">{{ $description }}</p>
        @endif
        @if (! $slot->isEmpty())
            <div class="type-body min-w-0 max-w-full">{{ $slot }}</div>
        @endif
    </div>
    @if ($hasActions)
        <div @class(['flex min-w-0 flex-wrap items-center gap-action', 'justify-center' => $centred])>{{ $actions }}</div>
    @endif
</div>
