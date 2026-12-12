@props(['name', 'description' => null, 'image' => null, 'colour' => null, 'effect' => null, 'soldOut' => false, 'selected' => false, 'disabled' => false, 'landscape' => false, 'zoomable' => true, 'reserveImage' => false])

{{-- A value shown with its picture and description (display mode "card"). A blocked value stays focusable like the pill; the server refuses it when it is pressed. A picture opens large in the viewer from its own enlarge control, laid over the card as a sibling (a button cannot sit inside the card button); the control shows while a pointer or a finger is on the card or a key focus is in it, so it does not crowd the grid. --}}
@php($canZoom = $image !== null && $zoomable)
@php($viewerImages = $canZoom ? [['url' => $image->url, 'alt' => $name, 'width' => $image->width, 'height' => $image->height]] : [])
<div @class(['group relative h-full w-full min-w-0']) @if ($canZoom) x-data="zoomablePicture" @endif>
<button
    type="button"
    aria-pressed="{{ $selected ? 'true' : 'false' }}"
    @if ($disabled) aria-disabled="true" @endif
    {{ ($disabled ? $attributes->except(['wire:click']) : $attributes)->class([
        'tap flex h-full w-full min-w-0 flex-col border bg-surface text-start text-text-strong',
        'border-action-primary outline-2 -outline-offset-2 outline-selected-indicator' => $selected,
        'border-border-subtle hover:border-border-emphasis active:bg-surface-sunken' => ! $selected && ! $disabled,
        'cursor-not-allowed border-border-subtle opacity-60' => $disabled,
    ]) }}
>
    @if ($image !== null)
        <img src="{{ $image->url }}" srcset="{{ $image->srcset }}" sizes="(min-width: 768px) 12rem, 45vw" alt="" width="{{ $image->width }}" height="{{ $image->height }}" loading="lazy" decoding="async" @class(['aspect-square' => ! $landscape, 'aspect-4/3' => $landscape, 'w-full border-b border-border object-cover'])>
    @elseif ($colour !== null)
        <svg aria-hidden="true" viewBox="0 0 4 3" preserveAspectRatio="none" @class(['aspect-square' => ! $landscape, 'aspect-4/3' => $landscape, 'w-full border-b border-border'])><rect width="4" height="3" fill="{{ $colour }}" /></svg>
    @elseif ($reserveImage)
        <span aria-hidden="true" @class(['block aspect-square' => ! $landscape, 'block aspect-4/3' => $landscape, 'w-full border-b border-border bg-surface-muted'])></span>
    @endif
    <span class="flex min-w-0 flex-col gap-title-desc-tight break-words px-1 py-title-desc-tight text-center">
        <span class="type-option-title">{{ $name }}</span>
        @if (filled($description))
            <span class="type-body whitespace-pre-line" data-option-description>{{ $description }}</span>
        @endif
        @if ($soldOut)
            <span class="type-eyebrow" data-sold-out>{{ __('wizard.sold_out') }}</span>
        @elseif ($effect !== null)
            <span class="type-data text-text-body" data-price-effect>{{ $effect }}</span>
        @endif
    </span>
</button>
@if ($canZoom)
    <button type="button" class="tap pointer-events-none absolute top-0 inset-e-0 inline-flex size-11 items-center justify-center opacity-0 group-hover:pointer-events-auto group-hover:opacity-100 group-focus-within:pointer-events-auto group-focus-within:opacity-100" x-on:click="openViewer(0)" aria-haspopup="dialog" aria-label="{{ __('wizard_details.zoom') }}: {{ $name }}" data-card-zoom>
        <span aria-hidden="true" class="inline-flex size-7 items-center justify-center border border-border bg-surface text-text-strong"><x-store.icon name="magnifying-glass-plus" size="sm" /></span>
    </button>
    <x-store.image-viewer :images="$viewerImages" />
@endif
</div>
