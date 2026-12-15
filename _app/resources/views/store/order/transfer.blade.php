@php
    $iban = preg_replace('/\s+/', '', (string) $transfer->iban_snapshot);
    $decimals = $order->currency_exponent;
    $amount = $decimals > 0 ? intdiv($order->total_minor, 10 ** $decimals).(new \NumberFormatter(app()->getLocale(), \NumberFormatter::DECIMAL))->getSymbol(\NumberFormatter::DECIMAL_SEPARATOR_SYMBOL).str_pad((string) ($order->total_minor % (10 ** $decimals)), $decimals, '0', STR_PAD_LEFT) : (string) $order->total_minor;
@endphp

{{-- The one thing this screen asks for: pay the right amount into the right account with the right reference, then say so. The amount and
     the time left head the card; every value a banking app needs sits on its own line with a copy button; the notice form closes it. --}}
<section class="flex min-w-0 flex-col border border-border bg-surface" aria-labelledby="transfer-heading" data-transfer-card>
    <div class="flex min-w-0 flex-col gap-stack border-b border-border bg-surface-muted px-card-compact py-card sm:flex-row sm:px-card sm:items-end sm:justify-between" data-transfer-amount x-data="copyText(@js($amount))">
        <div class="flex min-w-0 flex-col gap-title-desc-tight">
            <h2 id="transfer-heading" class="type-eyebrow">{{ __('order_page.transfer.title') }}</h2>
            <p class="type-caption text-text-muted">{{ __('order_page.transfer.amount_due') }}</p>
            <p class="type-price-lg tabular-nums text-text-strong break-words">{{ $total }}</p>
        </div>
        <div class="flex min-w-0 flex-col items-start gap-2 sm:items-end">
            <x-store.button variant="secondary" size="sm" class="gap-1.5" x-on:click="copy()">
                <x-store.icon name="document-duplicate" size="sm" x-show="! copied" />
                <x-store.icon name="check" size="sm" x-show="copied" x-cloak />
                <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('order_page.transfer.copied')) }} : {{ \Illuminate\Support\Js::from(__('order_page.transfer.copy')) }}">{{ __('order_page.transfer.copy') }}</span><span class="sr-only">: {{ __('order_page.transfer.amount') }}</span>
            </x-store.button>
        </div>
    </div>

    <div class="flex min-w-0 flex-col gap-stack px-card-compact py-card sm:px-card">
        <div class="flex min-w-0 items-center gap-2 border border-action-primary bg-surface-muted px-card-compact py-2" data-transfer-deadline>
            <x-store.icon name="clock" size="sm" class="text-text-muted" />
            <div class="flex min-w-0 flex-col gap-1">
                @include('store.order.countdown', ['deadline' => $deadlineAt])
                <p class="type-caption break-words">{{ __('store.order_thanks.deadline') }}: {{ $deadline }}</p>
            </div>
        </div>
        <p class="type-body break-words">{{ trans_choice('store.order_thanks.transfer_intro', (int) $hours, ['hours' => $hours]) }}</p>
        <div role="list" class="flex min-w-0 flex-col divide-y divide-border border-y border-border">
            @include('store.order.copy-row', ['marker' => 'iban', 'label' => __('store.order_thanks.iban'), 'value' => trim(chunk_split((string) $iban, 4, ' ')), 'copy' => $iban, 'strong' => true, 'ltr' => true])
            @include('store.order.copy-row', ['marker' => 'holder', 'label' => __('store.order_thanks.holder'), 'value' => $transfer->account_holder_snapshot, 'copy' => (string) $transfer->account_holder_snapshot, 'strong' => false, 'ltr' => false])
            @include('store.order.copy-row', ['marker' => 'reference', 'label' => __('order_page.transfer.reference'), 'value' => $order->order_number, 'copy' => $order->order_number, 'strong' => true, 'ltr' => true])
            @include('store.order.copy-row', ['marker' => 'bank', 'label' => __('store.order_thanks.bank'), 'value' => $transfer->bank_name_snapshot, 'copy' => null, 'strong' => false, 'ltr' => false])
        </div>
    </div>

    <div class="flex min-w-0 flex-col gap-stack border-t border-border px-card-compact pb-card sm:px-card">
        <livewire:store.bank-transfer-receipt-form :order-id="$order->id" />
        @if ($receiptWhatsApp)
            <p class="type-caption"><x-store.link :href="$receiptWhatsApp" :standalone="true" class="underline" rel="noopener" data-receipt-whatsapp>{{ __('order_page.transfer.whatsapp') }}</x-store.link></p>
        @endif
    </div>
</section>
