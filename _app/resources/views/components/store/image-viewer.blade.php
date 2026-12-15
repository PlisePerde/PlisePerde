@props(['images'])

{{-- The large picture viewer, drawn inside a component that carries the `imageViewer` state (resources/js/lib/image-viewer.js).
     The native dialog traps the focus and closes with Escape. --}}
<dialog x-ref="viewer" class="m-0 h-dvh max-h-none w-screen max-w-none border-0 bg-surface p-0 open:flex open:flex-col" aria-label="{{ __('wizard_details.zoomed_title') }}" x-on:keydown.stop="viewerKey($event)" x-on:resize.window="$el.open && paint()" data-image-viewer wire:ignore.self>
    <div class="flex items-center justify-between gap-action border-b border-border p-2">
        <p class="type-data min-w-0 text-text-strong" aria-live="polite" x-text="viewerCounter()" @if (count($images) < 2) hidden @endif></p>
        <div class="ms-auto flex items-center gap-1">
            <x-store.icon-button icon="magnifying-glass-minus" label="{{ __('ds2_commerce.viewer_zoom_out') }}" x-on:click="zoomOut()" x-bind:disabled="scale <= 1" data-viewer-zoom-out />
            <button type="button" class="tap type-data inline-flex min-w-16 items-center justify-center text-text-strong" x-on:click="resetZoom()" aria-label="{{ __('ds2_commerce.viewer_reset') }}" x-text="zoomLabel()" data-viewer-reset>%100</button>
            <x-store.icon-button icon="magnifying-glass-plus" label="{{ __('ds2_commerce.viewer_zoom_in') }}" x-on:click="zoomIn()" x-bind:disabled="scale >= 4" data-viewer-zoom-in />
            <x-store.icon-button icon="x-mark" label="{{ __('store.close') }}" x-on:click="$refs.viewer.close()" autofocus />
        </div>
    </div>
    <div x-ref="stage" class="relative min-h-0 flex-1 touch-none overflow-hidden bg-surface-muted select-none" x-bind:class="scale > 1 ? 'cursor-grab active:cursor-grabbing' : 'cursor-zoom-in'" x-on:wheel.prevent="wheel($event)" x-on:dblclick="toggleZoom($event)" x-on:pointerdown="press($event)" x-on:pointermove="drag($event)" x-on:pointerup="release($event)" x-on:pointercancel="release($event)" data-viewer-stage>
        @foreach ($images as $i => $image)
            <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" @if (filled($image['alt'])) title="{{ $image['alt'] }}" @endif width="{{ $image['width'] }}" height="{{ $image['height'] }}" loading="lazy" decoding="async" draggable="false" class="absolute inset-0 size-full object-contain" x-bind:hidden="viewerIndex !== {{ $i }}" x-on:load="viewerIndex === {{ $i }} && paint()" @if ($i > 0) hidden @endif>
        @endforeach
        @if (count($images) > 1)
            <x-store.icon-button icon="chevron-left" label="{{ __('ds2_commerce.viewer_previous') }}" class="absolute inset-s-2 top-1/2 -translate-y-1/2 border border-border bg-surface" x-on:click="stepViewer(-1)" x-on:dblclick.stop="" data-viewer-previous />
            <x-store.icon-button icon="chevron-right" label="{{ __('ds2_commerce.viewer_next') }}" class="absolute inset-e-2 top-1/2 -translate-y-1/2 border border-border bg-surface" x-on:click="stepViewer(1)" x-on:dblclick.stop="" data-viewer-next />
        @endif
    </div>
</dialog>
