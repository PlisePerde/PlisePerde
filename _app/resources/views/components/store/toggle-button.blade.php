@props(['name', 'label', 'pressed' => false, 'icon' => 'star', 'iconOn' => 'check', 'showState' => true, 'disabled' => false])

{{-- A button that is on or off (design-system.md §8.4): aria-pressed carries the state, so the name stays the same; the icon and the state word change for the eye. The value travels in a hidden input for forms and wire:model. --}}
<span {{ $attributes->only('class')->class('inline-flex max-w-full') }} x-data="storeToggleButton(@js($pressed))" data-toggle-button>
    <input type="hidden" id="{{ $name }}-value" name="{{ $name }}" value="{{ $pressed ? '1' : '0' }}" x-ref="value" @disabled($disabled) {{ $attributes->except('class') }}>
    <x-store.button variant="secondary" id="{{ $name }}" aria-pressed="{{ $pressed ? 'true' : 'false' }}" x-bind:aria-pressed="pressed" x-on:click="toggle" :disabled="$disabled">
        <span class="inline-flex" x-show="notPressed" @if ($pressed) x-cloak @endif><x-store.icon :name="$icon" size="sm" /></span>
        <span class="inline-flex" x-show="pressed" @unless ($pressed) x-cloak @endunless><x-store.icon :name="$iconOn" size="sm" /></span>
        <span class="min-w-0">{{ $label }}</span>
        @if ($showState)
            <span class="type-data" aria-hidden="true">
                <span x-show="pressed" @unless ($pressed) x-cloak @endunless>{{ __('fields.toggle.on') }}</span>
                <span x-show="notPressed" @if ($pressed) x-cloak @endif>{{ __('fields.toggle.off') }}</span>
            </span>
        @endif
    </x-store.button>
</span>
