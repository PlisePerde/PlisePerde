@props(['tabs', 'initial' => null, 'folded' => false, 'listOnly' => false])

@php
    $ids = array_keys($tabs);
    $initial ??= $ids[0] ?? '';
@endphp

@if ($listOnly)
    {{-- Only the tab list, for a block that draws it beside its own heading inside a storeTabs scope it opens itself; the panels follow as x-store.tab-panel. --}}
    <div role="tablist" aria-label="{{ $attributes->get('aria-label') }}" x-cloak {{ $attributes->except('aria-label')->class('flex gap-6 overflow-x-auto border-b border-(color:--tab-border)') }} x-on:keydown.right.prevent="step(1)" x-on:keydown.left.prevent="step(-1)" x-on:keydown.home.prevent="go(0)" x-on:keydown.end.prevent="go(ids.length - 1)">
        @foreach ($tabs as $id => $label)
            <button type="button" role="tab" id="tab-{{ $id }}" x-ref="{{ $id }}" aria-controls="panel-{{ $id }}" x-bind:aria-selected="active === @js($id)" x-bind:tabindex="active === @js($id) ? 0 : -1" x-bind:class="active === @js($id) ? 'tab-underline text-(color:--tab-fg-selected)' : 'text-(color:--tab-fg) hover:text-(color:--tab-fg-hover)'" x-on:click="active = @js($id)" class="tap type-label min-w-11 shrink-0 px-1 focus-visible:focus-ring-inset active:bg-(color:--tab-bg-active)">{{ $label }}</button>
        @endforeach
    </div>
@elseif ($folded)
    {{-- The same panels as folding blocks (U-06): each opens on its own and works without JavaScript. --}}
    <div {{ $attributes->class('border-t border-border') }} data-folded-sections>{{ $slot }}</div>
@else
{{-- Without JavaScript every panel is on the page under its own heading (AC-BR-07); Alpine marks the group ready, shows the tab list and hides the inactive panels. --}}
<div class="group/tabs" x-data="storeTabs(@js($initial), @js($ids))" {{ $attributes }}>
    <div role="tablist" aria-label="{{ $attributes->get('aria-label') }}" x-cloak class="flex gap-6 overflow-x-auto border-b border-(color:--tab-border)" x-on:keydown.right.prevent="step(1)" x-on:keydown.left.prevent="step(-1)" x-on:keydown.home.prevent="go(0)" x-on:keydown.end.prevent="go(ids.length - 1)">
        @foreach ($tabs as $id => $label)
            <button type="button" role="tab" id="tab-{{ $id }}" x-ref="{{ $id }}" aria-controls="panel-{{ $id }}" x-bind:aria-selected="active === @js($id)" x-bind:tabindex="active === @js($id) ? 0 : -1" x-bind:class="active === @js($id) ? 'tab-underline text-(color:--tab-fg-selected)' : 'text-(color:--tab-fg) hover:text-(color:--tab-fg-hover)'" x-on:click="active = @js($id)" class="tap type-label min-w-11 shrink-0 grow px-1 text-center focus-visible:focus-ring-inset active:bg-(color:--tab-bg-active)">{{ $label }}</button>
        @endforeach
    </div>
    <div class="flex flex-col gap-10 pt-6 group-data-[tabs-ready]/tabs:gap-0">{{ $slot }}</div>
</div>
@endif
