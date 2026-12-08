<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The order was cancelled because the bank transfer did not arrive in time (OTM-54, catalogue "bank_transfer_expired").
 * Transactional.
 */
final class BankTransferExpiredMail extends ShopMail
{
    public function __construct(private readonly Order $order)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.order.payment_expired.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-status', text: 'mail.order-status-text', with: [
            'withdrawalLines' => [],
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->order->locale,
            'number' => $this->order->order_number,
            'status' => 'payment_expired',
            'link' => app(OrderLinks::class)->signed($this->order),
            'withdrawalExempt' => false,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}
