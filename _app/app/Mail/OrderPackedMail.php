<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Your order is packed and ready to ship" (CK-028): an optional notice that is switched off until a manager turns the template on.
 * Transactional, no offer (IYS-03).
 */
final class OrderPackedMail extends ShopMail
{
    public function __construct(private readonly Order $order)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('optional_mail.packed.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $locale, 'brand' => $brand, 'number' => $this->order->order_number,
            'heading' => __('optional_mail.packed.heading', [], $locale),
            'greeting' => __('payment_notice.greeting', [], $locale),
            'body' => __('optional_mail.packed.body', ['number' => $this->order->order_number], $locale),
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
