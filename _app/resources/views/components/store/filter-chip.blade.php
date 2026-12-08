@props(['label'])

@php($removeLabel = __('store.remove_filter', ['label' => $label]))

{{-- An active filter as a removable chip; the whole chip is the remove button. --}}
<x-store.chip :removable="true" :remove-label="$removeLabel" :attributes="$attributes->except(['data-chip'])">{{ $label }}</x-store.chip>
