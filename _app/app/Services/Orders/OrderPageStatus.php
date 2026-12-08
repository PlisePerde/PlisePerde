<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderPaymentState;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Payments\UnknownPaymentReconciler;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The state part of the order page: the derived status (SPR-02), the payment state derived from the attempts (payments.md §3),
 * why a payment failed, why the order was cancelled, which money went back and how far production is (orders.md §3).
 */
final readonly class OrderPageStatus
{
    private const array PRODUCTION_STEPS = [OrderStatus::Placed, OrderStatus::InProduction, OrderStatus::QualityCheck, OrderStatus::Packed, OrderStatus::Shipped];

    /** Failure codes with their own customer text; everything else reads as a general decline. */
    private const array FAILURE_TEXTS = ['session_lost', UnknownPaymentReconciler::NOT_FOUND_AT_PROVIDER, 'amount_mismatch'];

    /** History reasons a customer may read; internal ones (fraud, stock) read as "cancelled by the shop". */
    private const array CUSTOMER_REASONS = ['payment_expired', 'customer_cancelled', 'customer_edit', 'customer_request_approved', 'cod_refused', 'consent_withdrawn'];

    public function __construct(
        private DerivedOrderStatusResolver $derived,
        private OrderPaymentStateResolver $payment,
        private MoneyFormatter $formatter,
        private GeneralSettings $general,
    ) {}

    /**
     * @return array{label: string, derived: string|null, payment: string|null, paymentState: OrderPaymentState, failure: string|null, cancellation: array{reason: string}|null, refunds: list<array{amount: string, date: string|null}>, production: list<array{label: string, done: bool}>, deliveredOn: string|null}
     */
    public function for(Order $order): array
    {
        $paymentState = $this->payment->for($order);
        $failure = $order->status === OrderStatus::PendingPayment && $paymentState === OrderPaymentState::Failed ? $this->payment->latestFailureCode($order) : null;

        $label = (string) __('store.order_page.status.'.$order->status->value);
        $derived = $this->derived->for($order)?->label();

        return [
            'label' => $label,
            'derived' => $derived,
            'payment' => $this->paymentLine($order, $paymentState, $derived ?? $label),
            'paymentState' => $paymentState,
            'failure' => $failure === null ? null : (string) __('order_page.failures.'.(in_array($failure, self::FAILURE_TEXTS, true) ? $failure : 'declined')),
            'cancellation' => $this->cancellation($order),
            'refunds' => $this->refunds($order),
            'production' => $this->production($order),
            'deliveredOn' => $this->deliveredOn($order),
        ];
    }

    /**
     * The words after the status: none for a free order or when they would only repeat the status ("Waiting for payment · Waiting for payment"),
     * and "pay on delivery" for a cash-on-delivery order that is not collected yet (T3A-015).
     */
    private function paymentLine(Order $order, OrderPaymentState $state, string $statusLabel): ?string
    {
        // "Waiting for payment" as the status already says it all, in whatever words the language uses for it.
        if ($order->total_minor === 0 || ($order->status === OrderStatus::PendingPayment && $state === OrderPaymentState::Awaiting)) {
            return null;
        }

        $line = $state === OrderPaymentState::Awaiting && $order->payment_method === PaymentMethod::CashOnDelivery
            ? (string) __('order_page.payment_state.on_delivery')
            : $state->label();

        return $line === $statusLabel ? null : $line;
    }

    /**
     * The day the delivery was recorded, for a delivered or completed order.
     */
    private function deliveredOn(Order $order): ?string
    {
        if (! in_array($order->status->value, OrderStatus::receivedValues(), true)) {
            return null;
        }

        $at = DB::table('order_status_history')->where('order_id', $order->id)->where('to_status', OrderStatus::Delivered->value)->max('occurred_at');

        return is_string($at) ? CarbonImmutable::parse($at, 'UTC')->setTimezone($this->general->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('LL') : null;
    }

    /**
     * @return array{reason: string}|null
     */
    private function cancellation(Order $order): ?array
    {
        if ($order->status !== OrderStatus::Cancelled) {
            return null;
        }

        $reason = (string) $this->derived->cancellationReason($order->id);

        return ['reason' => (string) __('order_page.cancel_reasons.'.(in_array($reason, self::CUSTOMER_REASONS, true) ? $reason : 'shop'))];
    }

    /**
     * Succeeded refunds with their amounts and dates; never the account they went to.
     *
     * @return list<array{amount: string, date: string|null}>
     */
    private function refunds(Order $order): array
    {
        return array_values(DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('r.order_id', $order->id)->where('o.status', 'succeeded')->orderBy('r.id')
            ->get(['r.amount_minor', 'o.resolved_at'])
            ->map(fn (stdClass $refund): array => [
                'amount' => $this->formatter->format(Money::ofMinor((int) $refund->amount_minor, $order->currency_code, $order->currency_exponent), app()->getLocale()),
                'date' => $refund->resolved_at === null ? null : CarbonImmutable::parse((string) $refund->resolved_at, 'UTC')->setTimezone($this->general->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('LL'),
            ])->all());
    }

    /**
     * Where a paid, unshipped order stands on the way from the workshop to the carrier.
     *
     * @return list<array{label: string, done: bool}>
     */
    private function production(Order $order): array
    {
        $current = array_search($order->status, self::PRODUCTION_STEPS, true);

        if ($current === false || $order->status === OrderStatus::Shipped) {
            return [];
        }

        $steps = [];

        foreach (self::PRODUCTION_STEPS as $index => $status) {
            $steps[] = ['label' => (string) __('store.order_page.status.'.$status->value), 'done' => $index <= $current];
        }

        return $steps;
    }
}
