@props(['days', 'text' => null, 'estimatedDate' => null])

@php
    $line = trans_choice('store.production_line', $days, ['days' => $text ?? $days]);
    preg_match('/^([^:]*:\s?)(.*)$/u', $line, $parts);
    [$label, $value] = $parts === [] ? ['', $line] : [$parts[1], $parts[2]];
@endphp
<p {{ $attributes->class('type-data min-w-0 break-words') }} data-production-line>
    <span class="min-w-0 break-words">{{ $label }}<strong class="block font-semibold md:inline">{{ $value }}</strong>@if ($estimatedDate !== null) · {{ __('store.estimated_delivery', ['date' => $estimatedDate]) }}@endif</span>
</p>
