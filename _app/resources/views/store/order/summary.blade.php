@php
    $totalRows = array_map(static fn (array $row): array => ['label' => __('order_page.summary.totals.'.$row['key']), 'value' => $row['amount'], 'total' => $row['key'] === 'total'], $summary['totals']);
@endphp
<div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack">
    <x-store.order-summary :title="__('order_page.summary.title')">
        <x-slot:items>
            <p class="type-caption">{{ __('order_page.summary.date') }}: {{ $summary['date'] }}</p>
            <ul role="list" class="flex min-w-0 flex-col divide-y divide-border border-y border-border">
                @foreach ($summary['lines'] as $line)
                    <li class="min-w-0 py-action">
                        @php
                            $meta = [__('order_page.summary.quantity', ['count' => $line['quantity']]), $line['size']];
                        @endphp
                        <x-store.cart-line variant="summary" :name="$line['name'].($line['variant'] ? ' — '.$line['variant'] : '')"
                            :meta="$meta" :choices="$line['choices']" :total="$line['total']" />
                    </li>
                @endforeach
            </ul>
            <x-store.summary-list data-order-totals :rows="$totalRows" />
        </x-slot:items>
        <x-slot:notes>
            @if ($summary['addresses'] !== [])
                <dl class="grid grid-cols-1 gap-stack sm:grid-cols-2" data-order-addresses>
                    @foreach ($summary['addresses'] as $address)
                        <div class="min-w-0"><dt class="type-eyebrow">{{ __('order_page.summary.addresses.'.$address['kind']) }}</dt><dd class="type-body break-words">{{ $address['text'] }}</dd></div>
                    @endforeach
                </dl>
            @endif
            @if ($summary['import_charges'])
                <p class="type-body" data-import-charges>{{ $summary['import_charges'] }}</p>
            @endif
        </x-slot:notes>
    </x-store.order-summary>
</div>
