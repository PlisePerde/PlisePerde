<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Part of your order is on its way" (CK-028): sent in place of the plain "handed to the carrier" notice when other parcels of the
 * same order are still waiting. Optional and off until a manager turns the template on. Transactional.
 */
final class PartialShipmentMail extends ShopMail
{
    public function __construct(private readonly Order $order, private readonly string $tracking)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('optional_mail.partial.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $locale, 'brand' => $brand, 'number' => $this->order->order_number, 'tracking' => $this->tracking,
            'heading' => __('optional_mail.partial.heading', [], $locale),
            'greeting' => __('payment_notice.greeting', [], $locale),
            'body' => __('optional_mail.partial.body', ['number' => $this->order->order_number, 'tracking' => $this->tracking], $locale),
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
