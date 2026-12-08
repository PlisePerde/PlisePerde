@props(['id', 'label', 'items' => [], 'href' => null, 'variant' => 'primary', 'menuLabel' => null, 'type' => 'button', 'disabled' => false])

@php
    // The chevron wears the same variant as the main action, whatever it is.
    $tone = in_array($variant, ['primary', 'secondary', 'dark', 'ghost', 'danger'], true) ? $variant : 'primary';
    $itemClasses = 'tap flex w-full items-center px-3 text-start text-sm text-text-strong hover:bg-surface-sunken focus-visible:bg-surface-sunken aria-disabled:cursor-not-allowed aria-disabled:text-text-subtle';
@endphp

{{-- A split button (design-system.md §8.4, APG menu button): the main action stays one press away, the chevron opens the other actions. An item is a link (href) or a button that carries its own attributes, such as wire:click. --}}
<div {{ $attributes->only('class')->class('relative inline-flex max-w-full') }} x-data="storeSplitButton" x-on:click.outside="close" x-on:focusout="leave" data-split-button>
    <div class="button-group">
        <x-store.button :variant="$tone" :href="$href" :type="$type" :disabled="$disabled" {{ $attributes->except('class') }}>{{ $label }}</x-store.button>
        <button
            type="button"
            id="{{ $id }}-trigger"
            x-ref="trigger"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="{{ $id }}-menu"
            aria-label="{{ $menuLabel ?? __('fields.split.more') }}"
            x-bind:aria-expanded="open"
            x-on:click="toggle"
            x-on:keydown="onTriggerKey"
            @disabled($disabled)
            class="tap store-button store-button-{{ $tone }} w-11 shrink-0"
        >
            <x-store.icon name="chevron-down" size="sm" />
        </button>
    </div>
    <div id="{{ $id }}-menu" role="menu" aria-labelledby="{{ $id }}-trigger" x-ref="menu" x-show="open" x-cloak x-on:keydown="onMenuKey" class="anchored-panel absolute end-0 top-full z-(--z-dropdown) min-w-52 border border-border-strong bg-surface">
        @foreach ($items as $item)
            @if (($item['href'] ?? null) !== null && ! ($item['disabled'] ?? false))
                <x-store.link :href="$item['href']" role="menuitem" tabindex="-1" x-on:click="chosen" :mark="false" class="{{ $itemClasses }}">{{ $item['label'] }}</x-store.link>
            @else
                <button type="button" role="menuitem" tabindex="-1" x-on:click="chosen" @if ($item['disabled'] ?? false) aria-disabled="true" @else {{ new \Illuminate\View\ComponentAttributeBag($item['attributes'] ?? []) }} @endif class="{{ $itemClasses }}">{{ $item['label'] }}</button>
            @endif
        @endforeach
    </div>
</div>
