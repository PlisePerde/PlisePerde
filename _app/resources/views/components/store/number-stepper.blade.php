@props(['name', 'label', 'value' => 0, 'min' => null, 'max' => null, 'step' => 1, 'unit' => null, 'hint' => null, 'error' => null, 'disabled' => false, 'decreaseLabel' => null, 'increaseLabel' => null])

@php
    $describedBy = trim(($unit !== null ? $name.'-unit ' : '').($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
    $config = ['value' => $value, 'min' => $min, 'max' => $max, 'step' => $step, 'unit' => $unit, 'disabled' => $disabled];
    $buttonClasses = 'tap inline-flex h-11 w-11 min-w-0 items-center justify-center hover:bg-surface-muted active:bg-surface-sunken disabled:cursor-not-allowed disabled:text-text-subtle disabled:hover:bg-surface';
@endphp

{{-- The general plus/minus number field (a count, a width step). The product quantity keeps its own server-driven x-store.quantity; this one is for any other bounded number. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" {{ $attributes->only('class') }}>
    <div @class(['inline-flex max-w-full items-stretch self-start border', 'border-border-strong' => $error === null, 'border-danger' => $error !== null]) x-data="storeStepper(@js($config))">
        <button type="button" x-cloak x-bind:disabled="decreaseBlocked" x-on:click="change(-1)" aria-controls="{{ $name }}" aria-label="{{ $decreaseLabel ?? __('controls.decrease') }}" class="{{ $buttonClasses }}" @disabled($disabled)>
            <x-store.icon name="minus" size="sm" />
        </button>
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="number"
            inputmode="decimal"
            value="{{ $value }}"
            @if ($min !== null) min="{{ $min }}" @endif
            @if ($max !== null) max="{{ $max }}" @endif
            step="{{ $step }}"
            x-ref="input"
            x-on:input="typed"
            x-on:change="settle"
            @disabled($disabled)
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($error !== null) aria-invalid="true" @endif
            {{ $attributes->except('class')->class('tap block w-24 min-w-12 shrink border-x border-y-0 border-border-subtle bg-surface type-field px-1 text-center tabular-nums text-text-strong disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-text-subtle [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none') }}
        >
        @if ($unit !== null)
            <span id="{{ $name }}-unit" class="type-data inline-flex items-center border-e border-border-subtle px-3">{{ $unit }}</span>
        @endif
        <button type="button" x-cloak x-bind:disabled="increaseBlocked" x-on:click="change(1)" aria-controls="{{ $name }}" aria-label="{{ $increaseLabel ?? __('controls.increase') }}" class="{{ $buttonClasses }}" @disabled($disabled)>
            <x-store.icon name="plus" size="sm" />
        </button>
        <output class="sr-only" for="{{ $name }}" aria-live="polite" x-text="text"></output>
    </div>
</x-store.field>
