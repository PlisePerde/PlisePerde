@props(['name', 'label', 'value' => null, 'min' => null, 'max' => null, 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false])

@php
    // Browsers draw the calendar in the page language; the hint names the allowed span in the same language.
    $locale = app()->getLocale();
    $shown = static fn (string $date): string => \Illuminate\Support\Carbon::parse($date)->locale($locale)->isoFormat('L');
    $hint ??= match (true) {
        $min !== null && $max !== null => __('controls.date_range_hint', ['min' => $shown($min), 'max' => $shown($max)]),
        $min !== null => __('ds2_forms.date.min_hint', ['min' => $shown($min)]),
        $max !== null => __('ds2_forms.date.max_hint', ['max' => $shown($max)]),
        default => __('controls.date_hint'),
    };
@endphp

{{-- A native date field with the shop's field chrome: no calendar library, so the phone's own picker opens. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" :required="$required" :optional="$optional" {{ $attributes->only('class') }}>
    <x-store.input
        :name="$name"
        type="date"
        :hint="$hint"
        :error="$error"
        :value="$value"
        :min="$min"
        :max="$max"
        :required="$required"
        :disabled="$disabled"
        lang="{{ $locale }}"
        {{ $attributes->except('class') }}
    />
</x-store.field>
