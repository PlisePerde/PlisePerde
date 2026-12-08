@props(['name', 'label', 'start' => null, 'end' => null, 'min' => null, 'max' => null, 'presets' => true, 'hint' => null, 'error' => null, 'required' => false, 'disabled' => false])

@php
    $config = [
        'today' => app(\App\Services\Localization\ShopClock::class)->today(),
        'min' => $min,
        'max' => $max,
        'messages' => ['order' => __('fields.date_range.order_error'), 'applied' => __('fields.date_range.applied', ['start' => ':start', 'end' => ':end'])],
    ];
@endphp

{{-- Two linked date fields (design-system.md §8.4): the end can not be before the start (a polite alert says so and both fields are marked invalid), each field bounds the other, and the presets fill both. The values travel as {name}_start and {name}_end. --}}
<x-store.fieldset :legend="$label" :name="$name" :hint="$hint" :error="$error" gap="gap-3" {{ $attributes->only('class') }} data-date-range>
    <div class="flex flex-col gap-3" x-data="storeDateRange(@js($config))">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-store.date-picker :name="$name.'_start'" :label="__('fields.date_range.start')" :value="$start" :min="$min" :max="$max" :required="$required" :disabled="$disabled" x-ref="start" x-on:change="changed" />
        <x-store.date-picker :name="$name.'_end'" :label="__('fields.date_range.end')" :value="$end" :min="$min" :max="$max" :required="$required" :disabled="$disabled" x-ref="end" x-on:change="changed" />
    </div>
    @if ($presets)
        <div role="group" aria-label="{{ __('fields.date_range.presets') }}" class="flex flex-wrap gap-2">
            <x-store.button variant="secondary" size="sm" data-days="7" x-on:click="preset" :disabled="$disabled">{{ __('fields.date_range.last_7') }}</x-store.button>
            <x-store.button variant="secondary" size="sm" data-days="30" x-on:click="preset" :disabled="$disabled">{{ __('fields.date_range.last_30') }}</x-store.button>
        </div>
    @endif
    <p id="{{ $name }}-order" role="alert" class="text-sm text-danger" x-text="message"></p>
    <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
    </div>
</x-store.fieldset>
