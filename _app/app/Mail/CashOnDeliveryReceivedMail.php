<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use App\Settings\PaymentSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "We received your cash-on-delivery order": it is held until the shop confirms it, then prepared and paid at the door. Sent when the
 * order is placed, so the customer is told the process without having to open the order page. Transactional, no offer (IYS-03).
 */
final class CashOnDeliveryReceivedMail extends ShopMail
{
    public function __construct(private readonly Order $order)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('payment_notice.cash_on_delivery.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $locale, 'brand' => $brand,
            'heading' => __('payment_notice.cash_on_delivery.subject', ['number' => $this->order->order_number], $locale),
            'greeting' => __('payment_notice.greeting', [], $locale),
            'body' => __('payment_notice.cash_on_delivery.body', ['number' => $this->order->order_number, 'hours' => app(PaymentSettings::class)->cash_on_delivery_confirmation_hours], $locale),
            'url' => app(OrderLinks::class)->signed($this->order), 'button' => __('payment_notice.view_order', [], $locale),
            'footer' => __('mail.order.footer', ['brand' => $brand], $locale),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}
