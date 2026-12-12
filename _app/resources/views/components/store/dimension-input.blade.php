@props(['name', 'label', 'min', 'max', 'unit' => 'cm', 'value' => null, 'error' => null, 'model' => null, 'debounceMs' => null, 'required' => false, 'optional' => false, 'disabled' => false, 'hideLabel' => false, 'placeholder' => null, 'tip' => null, 'tipLead' => null, 'hideHint' => false, 'decimals' => null, 'mark' => ','])

@php
    $rangeHint = __('store.dimension_range', ['min' => $min, 'max' => $max, 'unit' => $unit]);
    // With the range hint hidden from view it moves into the placeholder ("En (cm) - 30–200 cm arası") and stays in the markup for assistive technology.
    $shownPlaceholder = $placeholder !== null && $hideHint ? $placeholder.' - '.$rangeHint : $placeholder;
@endphp

<x-store.field :name="$name" :label="$label" :error="$error" :hint="$rangeHint" :required="$required" :optional="$optional" :hide-label="$hideLabel" :hide-hint="$hideHint">
    <x-store.tooltip :id="$name.'-tip'" :text="$tip" :lead="$tipLead" :wide="true" class="w-full">
    <div class="relative w-full" @if ($decimals !== null) x-data="storeDimensionField" @endif>
        <x-store.input :name="$name" type="text" inputmode="decimal" :value="$value" :hint="$rangeHint" :error="$error" :model="$model" :debounce-ms="$debounceMs" :unit-id="$name.'-unit'" :required="$required" :disabled="$disabled" {{ $attributes->merge(['enterkeyhint' => 'next', 'placeholder' => $shownPlaceholder] + ($decimals === null ? [] : ['x-on:beforeinput' => 'guard($event)', 'x-on:input.capture' => 'clean($event)', 'x-on:blur' => 'settle($event)', 'data-decimals' => $decimals, 'data-mark' => $mark]))->class('pe-12') }} />
        <span id="{{ $name }}-unit" class="type-data pointer-events-none absolute inset-y-0 inset-e-3 flex items-center">{{ $unit }}</span>
    </div>
    </x-store.tooltip>
</x-store.field>
