@props(['href' => null, 'selected' => false, 'removable' => false, 'removeLabel' => null, 'disabled' => false])

@php
    $classes = 'chip type-label';
    $state = $selected ? ['data-selected' => true] : [];
@endphp

{{-- The one chip (spec 064): a link, a toggle or a removable choice. It looks 32px high and takes presses on 44px; keep 8px between neighbours. A removable chip is one remove button whose name says what goes. --}}
@if ($href !== null && ! $disabled)
    <x-store.link :href="$href" {{ $attributes->class($classes)->merge($state + ($selected ? ['aria-current' => 'true'] : [])) }} data-chip>
        <span class="min-w-0">{{ $slot }}</span>
        @if ($removable)
            <x-store.icon name="x-mark" size="sm" />
            <span class="sr-only">{{ $removeLabel ?? __('store.cart.remove') }}</span>
        @endif
    </x-store.link>
@elseif ($href !== null)
    <span {{ $attributes->class($classes)->merge($state) }} aria-disabled="true" data-chip>{{ $slot }}</span>
@else
    <button type="button" {{ $attributes->class($classes)->merge($state + ($removable ? [] : ['aria-pressed' => $selected ? 'true' : 'false'])) }} @disabled($disabled) @if ($removable && $removeLabel !== null) aria-label="{{ $removeLabel }}" @endif data-chip>
        <span class="min-w-0">{{ $slot }}</span>
        @if ($removable)
            <x-store.icon name="x-mark" size="sm" />
            @if ($removeLabel === null)
                <span class="sr-only">{{ __('store.cart.remove') }}</span>
            @endif
        @endif
    </button>
@endif
