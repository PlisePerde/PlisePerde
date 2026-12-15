@props(['title', 'rows' => [], 'totalLabel' => null, 'total' => null, 'collapsible' => false, 'keepOpen' => false, 'boxed' => true])

@php
    $allRows = $total === null ? $rows : [...$rows, ['label' => $totalLabel ?? __('store.cart.total'), 'value' => $total, 'total' => true]];
@endphp

{{-- The one order summary (spec 064): the lines in the items slot, the amounts with the total last, the notes under them, then the footer slot. collapsible folds it behind a summary line that keeps the total in view; with x-data="summaryFold" it stands open on a wide screen. boxed false drops the frame where a column already draws one (the order page aside), so no box sits in a box. --}}
<section aria-label="{{ $title }}" {{ $attributes->class(['min-w-0', 'border border-border p-panel' => $boxed]) }} data-order-summary>
    @if ($collapsible)
        {{-- keepOpen: inside a Livewire view the fold keeps the state the visitor gave it through re-renders. --}}
        @if ($keepOpen)
        <details wire:ignore.self>
        @else
        <details>
        @endif
            <summary class="tap flex min-w-0 cursor-pointer flex-wrap items-center justify-between gap-x-4">
                <h2 class="type-section-title min-w-0">{{ $title }}</h2>
                @if ($total !== null)
                    <span class="type-price-lg ms-auto" data-order-summary-total>{{ $total }}</span>
                @endif
            </summary>
            <div class="flex min-w-0 flex-col gap-stack pt-stack">
                {{ $items ?? '' }}
                <x-store.summary-list :rows="$allRows" />
                {{ $notes ?? '' }}
            </div>
        </details>
    @else
        <div class="flex min-w-0 flex-col gap-stack">
            <h2 class="type-section-title">{{ $title }}</h2>
            {{ $items ?? '' }}
            <x-store.summary-list :rows="$allRows" />
            {{ $notes ?? '' }}
        </div>
    @endif
    @isset($footer)
        <div class="flex min-w-0 flex-col gap-action pt-stack">{{ $footer }}</div>
    @endisset
</section>
