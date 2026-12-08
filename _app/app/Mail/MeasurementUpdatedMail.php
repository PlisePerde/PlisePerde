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
 * Tells the customer the sizes of their order were updated after the on-site measurement and what the difference is (transactional,
 * IYS-03, Q-48). A rise or a drop says the team will contact the customer about the difference.
 */
final class MeasurementUpdatedMail extends ShopMail
{
    public const string STATE_SAME = 'same';

    public const string STATE_UP = 'up';

    public const string STATE_DOWN = 'down';

    /**
     * @param  list<array{name: string, from: string, to: string}>  $lines
     * @param  string  $state  one of the STATE_* constants
     */
    public function __construct(private readonly Order $order, private readonly array $lines, private readonly int $differenceMinor, private readonly string $state)
    {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('measurement.mail.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;
        $money = fn (int $minor): string => app(MoneyFormatter::class)->format(Money::ofMinor($minor, $this->order->currency_code, $this->order->currency_exponent), $locale);

        return new Content(
            view: 'mail.measurement-updated',
            text: 'mail.measurement-updated-text',
            with: [
                'brand' => app(GeneralSettings::class)->brand_name,
                'locale' => $locale,
                'number' => $this->order->order_number,
                'lines' => $this->lines,
                'difference' => $money(abs($this->differenceMinor)),
                'state' => $this->state,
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
