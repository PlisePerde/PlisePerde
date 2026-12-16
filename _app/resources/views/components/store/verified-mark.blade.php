@props(['label' => null, 'labelHidden' => false])

@php($label ??= __('store.reviews.verified'))

{{-- The verified-buyer seal (YRM-01, ADR-0817): the Heroicons micro check-badge filled with the verified colour, the tick an open cut-out. The path takes no stroke, so the forced-colours rule that strokes every icon cannot close the tick. The label carries the meaning; the seal is decoration. --}}
<span {{ $attributes->class('inline-flex min-w-0 items-center gap-1') }} data-verified-mark>
    <svg viewBox="1 1 14 14" class="icon-sm shrink-0 text-(color:--verified-mark-fill)" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" stroke="none" d="M15 8c0 .982-.472 1.854-1.202 2.402a2.995 2.995 0 0 1-.848 2.547 2.995 2.995 0 0 1-2.548.849A2.996 2.996 0 0 1 8 15a2.996 2.996 0 0 1-2.402-1.202 2.995 2.995 0 0 1-2.547-.848 2.995 2.995 0 0 1-.849-2.548A2.996 2.996 0 0 1 1 8c0-.982.472-1.854 1.202-2.402a2.995 2.995 0 0 1 .848-2.547 2.995 2.995 0 0 1 2.548-.849A2.995 2.995 0 0 1 8 1c.982 0 1.854.472 2.402 1.202a2.995 2.995 0 0 1 2.547.848c.695.695.978 1.645.849 2.548A2.996 2.996 0 0 1 15 8Zm-3.291-2.843a.75.75 0 0 1 .135 1.052l-4.25 5.5a.75.75 0 0 1-1.151.043l-2.25-2.5a.75.75 0 1 1 1.114-1.004l1.65 1.832 3.7-4.789a.75.75 0 0 1 1.052-.134Z" /></svg>
    <span @class(['type-caption min-w-0 break-words', 'sr-only' => $labelHidden])>{{ $label }}</span>
</span>
