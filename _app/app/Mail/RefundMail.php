<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the customer a refund has been made for a return (transactional, IYS-03). Only the amount and the order are named; when
 * the money shows on the account depends on the bank, which the text says without promising a number of days.
 */
final class RefundMail extends ShopMail
{
    public const string MANUAL_METHOD = 'manual_bank_transfer';

    public const string PROVIDER_METHOD = 'provider_api';

    public function __construct(private readonly Order $order, private readonly int $amountMinor, private readonly string $method = self::PROVIDER_METHOD)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.refund.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;

        return new Content(
            view: 'mail.refund',
            text: 'mail.refund-text',
            with: [
                'brand' => app(GeneralSettings::class)->brand_name,
                'locale' => $locale,
                'number' => $this->order->order_number,
                'amount' => app(MoneyFormatter::class)->format(Money::ofMinor($this->amountMinor, $this->order->currency_code, $this->order->currency_exponent), $locale),
                // Where the money goes back to (IAD-44): the card that paid, or the bank account the customer gave.
                'method' => __('returns.refund_method.'.($this->method === self::MANUAL_METHOD ? 'bank_account' : 'card'), [], $locale),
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
