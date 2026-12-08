<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Documents\OrderMailDocuments;
use App\Services\Localization\MoneyFormatter;
use App\Services\Messaging\Mail\OrderMailSummary;
use App\Services\Orders\LineWithdrawalStates;
use App\Services\Orders\OrderLinks;
use App\Services\Payments\CancellationRefunds;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\DB;

/**
 * Transactional e-mail for an order milestone (docs/03-domain/notifications.md, IYS-03: no commercial content).
 * The text comes from lang/{locale}/mail.php; an unknown status or missing text means nothing is sent.
 */
final class OrderStatusMail extends ShopMail
{
    public function __construct(private readonly Order $order, private readonly OrderStatus $status)
    {
        $this->aboutOrder($order);
    }

    public static function supports(OrderStatus $status): bool
    {
        return in_array($status, [OrderStatus::Placed, OrderStatus::InProduction, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled], true);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.order.'.$this->status->value.'.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.order-status',
            text: 'mail.order-status-text',
            with: [
                'brand' => app(GeneralSettings::class)->brand_name,
                'locale' => $this->order->locale,
                'number' => $this->order->order_number,
                'status' => $this->status->value,
                'link' => app(OrderLinks::class)->signed($this->order),
                // The confirmation of a placed order repeats what was bought and what it cost.
                'summary' => $this->status === OrderStatus::Placed ? app(OrderMailSummary::class)->of($this->order) : null,
                'promised' => $this->promisedDate(),
                'tracking' => $this->trackingLine(),
                'refundNotice' => $this->refundNotice(),
                'withdrawalExempt' => $this->status === OrderStatus::Placed && DB::table('order_items')->where('order_id', $this->order->id)->where('is_withdrawal_exempt', true)->exists(),
                'withdrawalLines' => $this->status === OrderStatus::Placed ? app(LineWithdrawalStates::class)->of($this->order->id, $this->order->locale) : [],
            ],
        );
    }

    /**
     * The "order received" e-mail carries the filled contract and pre-information form, the durable-medium confirmation of the
     * contract (MSF-05, YSL-20), and the order confirmation; the "delivered" e-mail carries the warranty certificate and the
     * delivery receipt of the installation (DOK-38).
     *
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        return array_map(
            static fn (array $copy): Attachment => Attachment::fromData(static fn (): string => $copy['bytes'], $copy['name'])->withMime('application/pdf'),
            app(OrderMailDocuments::class)->for($this->order, $this->status),
        );
    }

    /**
     * The tracking number of the parcel on the "shipped" e-mail, written in the order's language; nothing while none is known.
     */
    private function trackingLine(): ?string
    {
        if ($this->status !== OrderStatus::Shipped) {
            return null;
        }

        $number = DB::table('shipments')->where('order_id', $this->order->id)->whereNotNull('tracking_number')->orderByDesc('id')->value('tracking_number');

        if (! is_string($number) || $number === '') {
            return null;
        }

        return trans('mail.order.tracking', ['number' => $number], $this->order->locale);
    }

    /**
     * What happens to the money of a cancelled order that was already paid: the amount promised back and, for a bank transfer, what the
     * customer must send (TD-047). Nothing for an order that collected nothing.
     */
    private function refundNotice(): ?string
    {
        if ($this->status !== OrderStatus::Cancelled) {
            return null;
        }

        $intents = app(CancellationRefunds::class)->pending($this->order->id);
        $amount = (int) $intents->sum('amount_minor');

        if ($amount === 0) {
            return null;
        }

        $money = app(MoneyFormatter::class)->format(Money::ofMinor($amount, $this->order->currency_code, $this->order->currency_exponent), $this->order->locale);
        $key = $intents->contains('needs_bank_details', true) ? 'refund_bank' : 'refund_card';

        return (string) __('mail.order.'.$key, ['amount' => $money, 'email' => app(ContactSettings::class)->email], $this->order->locale);
    }

    /**
     * The promised delivery date of a placed order, written in the order's language; nothing while no date is promised.
     */
    private function promisedDate(): ?string
    {
        $promised = $this->order->getAttribute('promised_delivery_date');

        if ($this->status !== OrderStatus::Placed || $promised === null) {
            return null;
        }

        return __('mail.order.promised', ['date' => CarbonImmutable::parse((string) $promised)->settings(['locale' => $this->order->locale])->isoFormat('LL')], $this->order->locale);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}
