@props(['rows' => []])

@php
    $tones = ['success' => 'text-success', 'danger' => 'text-danger', 'muted' => 'text-text-muted'];
@endphp

{{-- Labels and amounts in one description list (spec 064). A row is ['label', 'value', 'tone' => success|danger|muted, 'total' => bool, 'data' => name]; data puts a data-<name> hook on the value. The slot adds further rows of the same shape. --}}
@if ($rows !== [] || ! $slot->isEmpty())
    <dl {{ $attributes->class('flex min-w-0 flex-col gap-title-desc-tight') }} data-summary-list>
        @foreach ($rows as $row)
            @php $isTotal = (bool) ($row['total'] ?? false); @endphp
            @php $hook = new \Illuminate\View\ComponentAttributeBag(filled($row['data'] ?? null) ? ['data-'.$row['data'] => true] : []); @endphp
            <div @class(['flex min-w-0 flex-wrap items-baseline justify-between gap-x-4', 'border-t border-border pt-action' => $isTotal && ! $loop->first]) data-summary-row>
                <dt @class(['min-w-0 break-words', 'type-body' => ! $isTotal, 'type-section-title' => $isTotal])>{{ $row['label'] }}</dt>
                <dd {{ $hook->class(['ms-auto min-w-0 text-end break-words tabular-nums', 'type-price' => ! $isTotal, 'type-price-lg' => $isTotal, $tones[$row['tone'] ?? ''] ?? '']) }}>{{ $row['value'] }}</dd>
            </div>
        @endforeach
        {{ $slot }}
    </dl>
@endif
