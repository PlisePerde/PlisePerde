@php
    $totalRows = array_map(static fn (array $row): array => ['label' => __('order_page.summary.totals.'.$row['key']), 'value' => $row['amount'], 'total' => $row['key'] === 'total', 'tone' => $row['tone'] ?? null], $summary['totals']);
@endphp
{{-- Read like a receipt: the date, the lines with the withdrawal note right under them (MSF-11), the amounts, then how it was paid and where it goes, one fact per line. --}}
<div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack lg:border-t-0 lg:pt-0">
    <x-store.order-summary :title="__('order_page.summary.title')" :boxed="false">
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
            @if ($withdrawalExempt || $withdrawalLines !== [])
                <div class="type-caption flex min-w-0 flex-col gap-list-item text-text-muted" data-order-withdrawal>
                    @if ($withdrawalExempt)
                        <p class="break-words" data-withdrawal-exempt>{{ __('store.cart.withdrawal_exempt') }}</p>
                    @endif
                    @if ($withdrawalLines !== [])
                        <ul role="list" class="flex flex-col gap-list-item" data-withdrawal-lines>
                            @foreach ($withdrawalLines as $line)
                                <li class="break-words">{{ $line['text'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
            <x-store.summary-list data-order-totals :rows="$totalRows" />
        </x-slot:items>
        <x-slot:notes>
            <dl class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack" data-order-addresses>
                <div class="flex min-w-0 flex-col gap-title-desc-tight" data-order-payment-method>
                    <dt class="type-eyebrow">{{ __('store.checkout.payment') }}</dt>
                    <dd class="type-body break-words text-text-strong">{{ $summary['payment_method'] }}</dd>
                </div>
                @foreach ($summary['addresses'] as $address)
                    <div class="flex min-w-0 flex-col gap-title-desc-tight">
                        <dt class="type-eyebrow">{{ __('order_page.summary.addresses.'.$address['kind']) }}</dt>
                        <dd class="type-body flex min-w-0 flex-col break-words text-text-strong">
                            @foreach ($address['lines'] as $addressLine)
                                <span class="wrap-anywhere">{{ $addressLine }}</span>
                            @endforeach
                        </dd>
                    </div>
                @endforeach
            </dl>
            @if ($summary['import_charges'])
                <p class="type-body" data-import-charges>{{ $summary['import_charges'] }}</p>
            @endif
        </x-slot:notes>
    </x-store.order-summary>
</div>
