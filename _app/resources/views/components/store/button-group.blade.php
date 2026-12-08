@props(['label', 'options' => [], 'mode' => 'actions', 'selected' => [], 'name' => null, 'size' => 'md'])

@php
    $toggle = $options !== [] && in_array($mode, ['single', 'multiple'], true);
    $chosen = array_map('strval', (array) $selected);
    $config = ['selected' => $chosen, 'multiple' => $mode === 'multiple'];
@endphp

{{-- Attached buttons in one group (design-system.md §8.4): either a set of related actions (the slot holds x-store.button) or, with options, a segmented toggle where every button keeps aria-pressed and the chosen values travel in one hidden input. --}}
@if ($toggle)
    <div role="group" aria-label="{{ $label }}" x-data="storeButtonGroup(@js($config))" {{ $attributes->only('class')->class('button-group') }} data-button-group="{{ $mode }}">
        @foreach ($options as $option)
            <x-store.button variant="secondary" :size="$size" x-on:click="press" data-value="{{ $option['value'] }}" aria-pressed="{{ in_array((string) $option['value'], $chosen, true) ? 'true' : 'false' }}" :disabled="(bool) ($option['disabled'] ?? false)">
                @if (($option['icon'] ?? null) !== null)
                    <x-store.icon :name="$option['icon']" size="sm" />
                @endif
                <span class="min-w-0">{{ $option['label'] }}</span>
            </x-store.button>
        @endforeach
        <input type="hidden" x-ref="value" @if ($name !== null) name="{{ $name }}" @endif value="{{ implode(',', $chosen) }}" {{ $attributes->except('class') }}>
    </div>
@else
    <div role="group" aria-label="{{ $label }}" {{ $attributes->class('button-group') }} data-button-group="actions">
        {{ $slot }}
    </div>
@endif
