<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Messaging\Mail\OrderMailSummary;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Your payment is confirmed": sent when the shop approves a bank transfer (transactional, IYS-03: no offer). Card payments are
 * confirmed on the spot by the order mail, so this one exists for payments the customer cannot see being accepted.
 */
final class PaymentConfirmedMail extends ShopMail
{
    public function __construct(private readonly Order $order)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('automation_mail.payment_confirmed.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;
        $total = Money::ofMinor($this->order->total_minor, $this->order->currency_code, $this->order->currency_exponent);

        return new Content(
            view: 'mail.payment-confirmed',
            text: 'mail.payment-confirmed-text',
            with: [
                'brand' => app(GeneralSettings::class)->brand_name,
                'locale' => $locale,
                'number' => $this->order->order_number,
                'amount' => app(MoneyFormatter::class)->format($total, $locale),
                'link' => app(OrderLinks::class)->signed($this->order),
                'summary' => app(OrderMailSummary::class)->of($this->order),
            ],
        );
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}
