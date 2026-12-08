<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "We could not take your payment": a card payment that reconciliation found failed or unknown to the provider. Nothing was charged; the
 * customer may try again from the order page. Transactional, no offer (IYS-03).
 */
final class PaymentFailedMail extends ShopMail
{
    public function __construct(private readonly Order $order)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('payment_notice.payment_failed.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;
        $brand = app(GeneralSettings::class)->brand_name;
        $body = __('payment_notice.payment_failed.body', ['number' => $this->order->order_number], $locale);

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $locale, 'brand' => $brand,
            'heading' => __('payment_notice.payment_failed.subject', ['number' => $this->order->order_number], $locale),
            'greeting' => __('payment_notice.greeting', [], $locale),
            'body' => $body,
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
