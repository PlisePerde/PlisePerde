@props(['name', 'title', 'variant' => 'modal', 'size' => 'md', 'close' => null, 'heading' => false])

@php
    // wide holds a whole section (the home page fabric finder); a drawer has no room for one and stays at its largest width.
    $modalWidths = ['sm' => 'max-w-sm', 'md' => 'max-w-lg', 'lg' => 'max-w-2xl', 'xl' => 'max-w-4xl', 'wide' => 'max-w-7xl'];
    $drawerWidths = ['sm' => 'max-w-xs', 'md' => 'max-w-sm', 'lg' => 'max-w-md', 'xl' => 'max-w-lg', 'wide' => 'max-w-lg'];
    $size = array_key_exists($size, $modalWidths) ? $size : 'md';
    $panelClasses = [
        'modal' => 'left-1/2 top-1/2 max-h-(--sheet-max-height) w-[calc(100%-2rem)] -translate-x-1/2 -translate-y-1/2 '.$modalWidths[$size],
        'sheet' => 'inset-x-0 bottom-0 max-h-(--sheet-max-height) w-full pb-safe',
        'drawer-left' => 'inset-y-0 inset-s-0 w-full '.$drawerWidths[$size],
        'drawer-right' => 'inset-y-0 inset-e-0 w-full '.$drawerWidths[$size],
        // A bottom sheet on a phone and a drawer at the end of a wide screen.
        'sheet-drawer' => 'max-lg:inset-x-0 max-lg:bottom-0 max-lg:max-h-(--sheet-max-height) pb-safe lg:inset-y-0 lg:inset-e-0 lg:w-full '.['sm' => 'lg:max-w-xs', 'md' => 'lg:max-w-sm', 'lg' => 'lg:max-w-md', 'xl' => 'lg:max-w-lg', 'wide' => 'lg:max-w-lg'][$size],
    ][$variant] ?? '';
    $hasFooter = isset($footer) && ! $footer->isEmpty();
@endphp

{{-- Two ways to open it. By default the browser owns the state: the window events open-{name} and close-{name} show and hide it. With close the server owns it: a Livewire view prints the dialog only while it is open, and Escape, the backdrop, the close button and the Android back gesture call that action. --}}
<div @if ($close === null) x-data="storeDialog" x-on:open-{{ $name }}.window="show($event.detail)" x-effect="if (! open) $dispatch('{{ $name }}-closed')" x-on:close-{{ $name }}.window="hide()" x-on:keydown.escape.window="hide()" x-show="open" x-cloak @else x-data="layerBack(@js($close))" wire:keydown.escape="{{ $close }}" @endif role="dialog" aria-modal="true" aria-labelledby="{{ $name }}-title" class="fixed inset-0 z-(--z-sheet)">
    <div class="fixed inset-0 z-(--z-backdrop) bg-(color:--dialog-backdrop)" aria-hidden="true" @if ($close === null) x-on:click="hide()" @else wire:click="{{ $close }}" @endif></div>
    <div x-trap.noscroll.inert="{{ $close === null ? 'open' : 'true' }}" {{ $attributes->class(['fixed z-(--z-sheet) flex flex-col overflow-y-auto overscroll-none border border-(color:--dialog-border) bg-(color:--dialog-bg) shadow-(--dialog-shadow)', $panelClasses]) }}>
        {{-- The heading stays at the top while the content scrolls, so the way out is never scrolled away; on a very low screen it scrolls with the rest. --}}
        <div class="sticky top-0 z-(--z-local) flex shrink-0 items-start justify-between gap-action border-b border-(color:--dialog-border) bg-(color:--dialog-bg) py-title-desc ps-card pe-title-desc short:static">
            <{{ $heading ? 'h2' : 'p' }} id="{{ $name }}-title" class="type-section-title min-w-0 self-center break-words">{{ $title }}</{{ $heading ? 'h2' : 'p' }}>
            @if ($close === null)
                <x-store.icon-button icon="x-mark" label="{{ __('store.close') }}" x-on:click="hide()" />
            @else
                <x-store.icon-button icon="x-mark" label="{{ __('store.close') }}" wire:click="{{ $close }}" />
            @endif
        </div>
        <div @class(['min-w-0 break-words p-card', 'flex-1' => $hasFooter])>{{ $slot }}</div>
        @if ($hasFooter)
            {{-- The actions stay in reach at the bottom while the screen has the height for it. --}}
            <div {{ $footer->attributes->class('flex shrink-0 flex-col gap-action border-t border-(color:--dialog-border) bg-(color:--dialog-bg) p-card roomy:sticky roomy:bottom-0 roomy:z-(--z-local)') }}>{{ $footer }}</div>
        @endif
    </div>
</div>
