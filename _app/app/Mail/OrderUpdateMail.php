<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Transactional e-mail about a package (KRG-33, IYS-03: no commercial content). The text comes from
 * lang/{locale}/order_updates.php; a changed delivery date has its own message (DeliveryDateChangedMail).
 */
final class OrderUpdateMail extends ShopMail
{
    /**
     * @param  array<string, string>  $parameters  `tracking`
     */
    public function __construct(private readonly Order $order, private readonly string $kind, private readonly array $parameters = [])
    {
        $this->aboutOrder($order);
    }

    public static function supports(string $kind): bool
    {
        return in_array(ShipmentStatus::tryFrom($kind), [ShipmentStatus::HandedOver, ShipmentStatus::OutForDelivery, ShipmentStatus::Delivered, ShipmentStatus::DeliveryFailed], true);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('order_updates.'.$this->kind.'.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $replace = $this->parameters + ['number' => $this->order->order_number];

        return new Content(
            view: 'mail.order-update',
            text: 'mail.order-update-text',
            with: [
                'brand' => app(GeneralSettings::class)->brand_name,
                'locale' => $this->order->locale,
                'subjectLine' => (string) __('order_updates.'.$this->kind.'.subject', $replace, $this->order->locale),
                'heading' => (string) __('order_updates.'.$this->kind.'.heading', [], $this->order->locale),
                'body' => (string) __('order_updates.'.$this->kind.'.body', $replace, $this->order->locale),
                'link' => app(OrderLinks::class)->signed($this->order),
            ],
        );
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}
