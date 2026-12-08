<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

/**
 * The heading and the plain-language explanation of the single order page, chosen by the order's real state (page-map.md §6,
 * error-empty-states.md §4-5, page-header.md type "order"): waiting for payment, expired, cancelled with its reason, shipped,
 * delivered or in the workshop. The state details below the heading come from OrderPageStatus.
 */
final readonly class OrderPageHeadline
{
    /**
     * @return array{key: string, title: string, lead: string|null}
     */
    public function for(Order $order): array
    {
        $key = $this->key($order);
        $lead = Lang::has('order_states.lead.'.$key) ? (string) __('order_states.lead.'.$key) : null;

        return [
            'key' => $key,
            'title' => (string) __('order_states.title.'.$key),
            'lead' => match ($key) {
                'cancelled' => $this->cancellationSentence($order),
                'awaiting_cod' => (string) __('order_states.lead.awaiting_cod', ['hours' => app(PaymentSettings::class)->cash_on_delivery_confirmation_hours]),
                default => $lead,
            },
        ];
    }

    private function key(Order $order): string
    {
        return match ($order->status) {
            OrderStatus::PendingPayment => match (true) {
                $order->payment_method->isCard() => 'payment_incomplete',
                $order->payment_method === PaymentMethod::CashOnDelivery => 'awaiting_cod',
                default => 'awaiting_payment',
            },
            OrderStatus::Cancelled => $this->cancellationReason($order) === OrderStatusTransitionService::REASON_PAYMENT_EXPIRED ? 'expired' : 'cancelled',
            OrderStatus::InProduction, OrderStatus::QualityCheck, OrderStatus::Packed => 'preparing',
            OrderStatus::Shipped => 'shipped',
            OrderStatus::Delivered, OrderStatus::Completed => 'delivered',
            default => 'received',
        };
    }

    private function cancellationReason(Order $order): ?string
    {
        $reason = DB::table('order_status_history')->where('order_id', $order->id)->where('to_status', OrderStatus::Cancelled->value)->orderByDesc('id')->value('reason_code');

        return is_string($reason) ? $reason : null;
    }

    /**
     * Internal reasons (fraud, notes of the staff) read as "cancelled by the shop".
     */
    private function cancellationSentence(Order $order): string
    {
        $code = $this->cancellationReason($order) ?? 'other';
        $translated = __('order_states.reason.'.$code);

        return (string) ($translated === 'order_states.reason.'.$code ? __('order_states.reason.other') : $translated);
    }
}
