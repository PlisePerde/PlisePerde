<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The promised delivery date moved (SPR-32, MSF-28): the old and the new date and the reason, sent only when the person changing it
 * approved the message.
 */
final class DeliveryDateChangedMail extends ShopMail
{
    public function __construct(private readonly Order $order, private readonly ?string $previousDate, private readonly string $newDate, public readonly string $reason)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('payment_notice.delivery_date.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $locale, 'brand' => $brand,
            'heading' => __('payment_notice.delivery_date.subject', ['number' => $this->order->order_number], $locale),
            'greeting' => __('payment_notice.greeting', [], $locale),
            'body' => __('payment_notice.delivery_date.body', ['number' => $this->order->order_number, 'old' => $this->previousDate === null ? '—' : $this->date($this->previousDate, $locale), 'new' => $this->date($this->newDate, $locale)], $locale)
                .' '.__('payment_notice.delivery_date.reason', ['reason' => rtrim(trim($this->reason), '.').'.'], $locale),
            'url' => app(OrderLinks::class)->signed($this->order), 'button' => __('payment_notice.view_order', [], $locale),
            'footer' => __('mail.order.footer', ['brand' => $brand], $locale),
        ]);
    }

    private function date(string $value, string $locale): string
    {
        return CarbonImmutable::parse($value)->settings(['locale' => $locale])->isoFormat('LL');
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}
