<div class="flex min-w-0 flex-col gap-title-desc" data-order-state>
    <p class="type-section-title break-words">
        <span data-order-status>{{ $state['derived'] ?? $state['label'] }}</span>
        @if ($state['payment'] !== null)
            <span class="type-caption">· <span data-payment-state>{{ $state['payment'] }}</span></span>
        @endif
    </p>
    @if ($state['failure'] && ($showFailure ?? true))
        <x-store.alert variant="danger" data-payment-failure>{{ $state['failure'] }}</x-store.alert>
    @endif
    @if ($state['paymentState'] === \App\Enums\OrderPaymentState::Checking)
        <x-store.payment-state-panel state="verifying" :message="__('order_page.checking')" data-payment-checking />
    @endif
    @if ($state['deliveredOn'])
        <p class="type-body" data-delivered-on>{{ __('order_page.delivered_on', ['date' => $state['deliveredOn']]) }}</p>
    @endif
    @if ($state['cancellation'])
        <p class="type-body break-words" data-cancel-reason>{{ __('order_page.cancel_reason_label') }}: {{ $state['cancellation']['reason'] }}</p>
    @endif
    @if ($state['refunds'] !== [])
        <ul role="list" class="type-body flex flex-col gap-list-item" data-order-refunds>
            @foreach ($state['refunds'] as $refund)
                <li class="break-words">{{ __('order_page.refund', ['amount' => $refund['amount'], 'date' => $refund['date'] ?? '—']) }}</li>
            @endforeach
        </ul>
    @endif
    @if ($state['production'] !== [])
        <ol class="flex flex-wrap gap-action" data-order-production aria-label="{{ __('order_page.production') }}">
            @foreach ($state['production'] as $step)
                <li @class(['type-body border px-card-compact py-1', 'border-text-strong font-medium text-text-strong' => $step['done'], 'border-border text-text-muted' => ! $step['done']]) @if ($step['done']) aria-current="step" @endif>{{ $step['label'] }}</li>
            @endforeach
        </ol>
    @endif
</div>
