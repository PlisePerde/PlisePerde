@props(['size' => 'size-4', 'label' => null])

{{-- The spinning mark (design-system.md §8): it turns only when motion is allowed, and stands still as an arc otherwise. A label makes it an image for assistive technology; without one it is decoration beside a text. --}}
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" {{ $attributes->class(['store-spinner', $size, 'shrink-0 motion-safe:animate-spin']) }} @if ($label !== null) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>
    <circle cx="12" cy="12" r="9" class="opacity-25" />
    <path d="M21 12a9 9 0 0 0-9-9" stroke-linecap="butt" />
</svg>
