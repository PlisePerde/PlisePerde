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
 * "We could not accept your bank transfer" (ODM-32): when the amount received was short, the missing difference is written so the
 * customer can send it and upload a new receipt. Transactional, no offer (IYS-03).
 */
final class BankTransferRejectedMail extends ShopMail
{
    public function __construct(private readonly Order $order, private readonly ?int $shortByMinor = null)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('payment_notice.transfer_rejected.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;
        $brand = app(GeneralSettings::class)->brand_name;
        $body = $this->shortByMinor === null || $this->shortByMinor <= 0
            ? __('payment_notice.transfer_rejected.body', ['number' => $this->order->order_number], $locale)
            : __('payment_notice.transfer_rejected.short_body', ['number' => $this->order->order_number, 'amount' => app(MoneyFormatter::class)->format(Money::ofMinor($this->shortByMinor, $this->order->currency_code, $this->order->currency_exponent), $locale)], $locale);

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $locale, 'brand' => $brand,
            'heading' => __('payment_notice.transfer_rejected.subject', ['number' => $this->order->order_number], $locale),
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
