@props(['label'])

{{-- A row of tags that wraps onto the next line (design-system.md §8); the group carries one name for the set. --}}
<div role="group" aria-label="{{ $label }}" {{ $attributes->class('flex flex-wrap items-center gap-2') }} data-tag-group>{{ $slot }}</div>
