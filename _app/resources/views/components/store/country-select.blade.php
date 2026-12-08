@props(['name' => 'country', 'label', 'selected' => null, 'countries' => null, 'priority' => [], 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false])

@php
    $all = $countries ?? app(\App\Services\Customers\CustomerCountries::class)->options();
    $top = array_intersect_key($all, array_flip($priority));
    $options = $top + array_diff_key($all, $top);
@endphp

{{-- A searchable country list (design-system.md §8.4): the combobox with the shop's country names in the page language. Countries named in priority come first (the home country, the selling countries). --}}
<x-store.combobox :name="$name" :label="$label" :options="$options" :selected="$selected" :placeholder="__('fields.country.placeholder')" :hint="$hint" :error="$error" :required="$required" :optional="$optional" :disabled="$disabled" {{ $attributes }} />
