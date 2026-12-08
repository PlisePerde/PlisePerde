<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\CheckoutData;
use App\Enums\OrderActor;
use App\Enums\OrderSource;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Services\Payments\AvailablePaymentMethods;
use App\Services\Payments\BankTransferPayments;
use App\Services\Payments\CashOnDeliveryPayments;

/**
 * Plans the payment of a fresh order inside the order transaction, so no order is committed without the record its payment method
 * needs. Bank transfer and cash on delivery get their pending attempt here; a card attempt is opened on the payment page, because
 * it starts at the provider and nothing outside is called inside this transaction (SPT-35). A zero-total order plans nothing
 * (ODM-06). The staff exchange channel opens its own payment.
 */
final readonly class CheckoutPaymentOpener
{
    public function __construct(private BankTransferPayments $bankTransfers, private CashOnDeliveryPayments $cashOnDelivery, private AvailablePaymentMethods $methods) {}

    public function open(Order $order, CheckoutData $data): void
    {
        if ((OrderSource::tryFrom($data->source) ?? OrderSource::Storefront)->historyActor() === OrderActor::Admin || $order->total_minor === 0) {
            return;
        }

        // A transfer needs a shop account in the order's currency; the payment page offers the method only then.
        if ($order->payment_method === PaymentMethod::BankTransfer && in_array(PaymentMethod::BankTransfer, $this->methods->forCurrency($order->currency_code), true)) {
            $this->bankTransfers->startOnce($order);
        }

        if ($order->payment_method === PaymentMethod::CashOnDelivery) {
            $this->cashOnDelivery->start($order);
        }
    }
}
