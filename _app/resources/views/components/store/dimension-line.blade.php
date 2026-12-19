@props(['label' => null])

{{-- The dimension line of a technical drawing, its measure in the middle (DS-45d): the number of a part, or a span. Without a label it is decoration. --}}
<p @if ($label === null) aria-hidden="true" @endif {{ $attributes->class('dimension-line') }} data-dimension-line>
    <span aria-hidden="true" class="dimension-line-rule"></span>
    @if ($label !== null)
        <span class="type-eyebrow min-w-0 leading-none tabular-nums">{{ $label }}</span>
        <span aria-hidden="true" class="dimension-line-rule"></span>
    @endif
</p>
