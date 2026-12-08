<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Reminds the customer to hand the return parcel to the carrier with the code (returns.shipment_wait_days). Transactional.
 */
final class ReturnShipmentReminderMail extends ShopMail
{
    public function __construct(private readonly Order $order, private readonly string $code)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('returns.mail.shipment_reminder.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.return-status', text: 'mail.return-status-text', with: [
            'pieces' => [],
            'notice' => null,
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->order->locale,
            'number' => $this->order->order_number,
            'step' => 'shipment_reminder',
            'note' => null,
            'code' => $this->code,
            'link' => app(OrderLinks::class)->signed($this->order),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}
