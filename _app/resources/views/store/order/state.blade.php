@php
    // The payment is said once, as a fact with its mark; the stage of the order is told by the heading and the order timeline, and
    // here only where no timeline is drawn.
    $paymentMark = match ($state['paymentState']) {
        \App\Enums\OrderPaymentState::Received, \App\Enums\OrderPaymentState::DepositReceived => ['icon' => 'check-circle', 'tone' => 'text-success'],
        \App\Enums\OrderPaymentState::Failed => ['icon' => 'x-circle', 'tone' => 'text-danger'],
        \App\Enums\OrderPaymentState::Checking => ['icon' => 'arrow-path', 'tone' => 'text-text-muted'],
        \App\Enums\OrderPaymentState::Refunded, \App\Enums\OrderPaymentState::PartiallyRefunded, \App\Enums\OrderPaymentState::RefundPending => ['icon' => 'arrow-uturn-left', 'tone' => 'text-text-muted'],
        default => ['icon' => 'clock', 'tone' => 'text-text-muted'],
    };
    // Nothing to say leaves no empty block behind, so the gap above the transfer card stays one gap.
    $hasState = $state['payment'] !== null || ($showStatus ?? true) || ($state['failure'] && ($showFailure ?? true))
        || $state['paymentState'] === \App\Enums\OrderPaymentState::Checking || $state['deliveredOn'] || $state['cancellation']
        || $state['refunds'] !== [] || ($state['production'] !== [] && ($showProduction ?? true));
@endphp
@if ($hasState)
<div class="flex min-w-0 flex-col gap-title-desc" data-order-state>
    @if ($state['payment'] !== null)
        <p class="flex min-w-0 items-center gap-2" data-payment-fact="{{ $state['paymentState']?->value }}">
            <x-store.icon :name="$paymentMark['icon']" class="{{ $paymentMark['tone'] }}" />
            <span class="type-card-title min-w-0 break-words text-text-strong">{{ $state['payment'] }}</span>
        </p>
    @endif
    @if ($showStatus ?? true)
        <p class="type-body break-words" data-order-status>{{ $state['derived'] ?? $state['label'] }}</p>
    @endif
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
    @if ($state['production'] !== [] && ($showProduction ?? true))
        {{-- Where the made-to-measure order is: reached steps carry a check, the current one is green and named for screen readers;
             a vertical rail on a phone, one row of equal segments from the small breakpoint up. Hidden where the order timeline already
             shows the same path. --}}
        @php $current = array_key_last(array_filter($state['production'], static fn (array $step): bool => $step['done'])); @endphp
        <ol class="flex min-w-0 flex-col sm:flex-row" data-order-production aria-label="{{ __('order_page.production') }}">
            @foreach ($state['production'] as $index => $step)
                @php $reached = $step['done']; $isCurrent = $index === $current; @endphp
                <li @class([
                    'flex min-w-0 items-center gap-2 border-s-2 py-2 ps-3 sm:flex-1 sm:flex-col sm:items-start sm:border-s-0 sm:border-t-2 sm:ps-0 sm:pe-2 sm:pt-2',
                    'border-action-primary text-text-strong' => $reached,
                    'border-border text-text-muted' => ! $reached,
                ]) @if ($isCurrent) aria-current="step" @endif>
                    <span @class([
                        'inline-flex size-5 shrink-0 items-center justify-center border type-caption tabular-nums',
                        'border-action-primary bg-action-primary text-action-primary-fg' => $reached,
                        'border-border bg-surface text-text-muted' => ! $reached,
                    ]) aria-hidden="true">
                        @if ($reached && ! $isCurrent)<x-store.icon name="check" size="xs" />@else{{ $index + 1 }}@endif
                    </span>
                    <span @class(['type-body min-w-0 break-words', 'font-medium' => $isCurrent])>{{ $step['label'] }}</span>
                </li>
            @endforeach
        </ol>
    @endif
</div>
@endif
