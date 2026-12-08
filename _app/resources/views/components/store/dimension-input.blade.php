@props(['name', 'label', 'min', 'max', 'unit' => 'cm', 'value' => null, 'error' => null, 'model' => null, 'debounceMs' => null, 'required' => false, 'optional' => false, 'disabled' => false])

@php
    $rangeHint = __('store.dimension_range', ['min' => $min, 'max' => $max, 'unit' => $unit]);
@endphp

<x-store.field :name="$name" :label="$label" :error="$error" :hint="$rangeHint" :required="$required" :optional="$optional">
    <div class="relative">
        <x-store.input :name="$name" type="text" inputmode="decimal" :value="$value" :hint="$rangeHint" :error="$error" :model="$model" :debounce-ms="$debounceMs" :unit-id="$name.'-unit'" :required="$required" :disabled="$disabled" {{ $attributes->merge(['enterkeyhint' => 'next'])->class('pe-12') }} />
        <span id="{{ $name }}-unit" class="type-data pointer-events-none absolute inset-y-0 inset-e-3 flex items-center">{{ $unit }}</span>
    </div>
</x-store.field>
