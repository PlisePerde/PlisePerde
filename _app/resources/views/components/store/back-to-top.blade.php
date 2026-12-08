@props(['target' => '#main'])

{{-- A fixed button that appears once the first screen has scrolled away. The sentinel is one screen tall at the top of the page; the button shows when it leaves the viewport (no scroll listener). It scrolls up, moves focus to the target so the next Tab starts at the top, and does not animate for visitors who asked for less motion. Without JavaScript it stays hidden: the page is reachable by the skip link and the keyboard. --}}
<div x-data="storeBackToTop(@js($target))" data-back-to-top>
    <div class="pointer-events-none absolute inset-x-0 top-0 h-dvh" x-ref="sentinel" aria-hidden="true" data-back-to-top-sentinel></div>
    <button type="button" x-ref="button" x-on:click="top" hidden aria-label="{{ __('layout.back_to_top.label') }}" {{ $attributes->class('back-to-top tap fixed inset-e-4 z-(--z-sticky) inline-flex size-11 items-center justify-center border border-border-strong bg-surface text-text-strong hover:bg-surface-muted active:bg-surface-sunken') }}>
        <x-store.icon name="arrow-up" size="size-5" />
    </button>
</div>
