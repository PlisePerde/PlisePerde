<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\ReturnStatus;
use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Services\Returns\ReturnDestination;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The `return_status` e-mail (notifications.md, IAD-21, IAD-23, IAD-24): what happened to the request, the staff's note when
 * there is one, and the carrier code while the shop waits for the parcel. The confirmation of a new request names the day and the
 * reason of the notice (durable medium, MSF-14). Transactional (IYS-03); no commercial content.
 */
final class ReturnStatusMail extends ShopMail
{
    /**
     * @param  list<string>  $pieces  "2 × Product name", shown in the confirmation of a new request
     */
    public function __construct(
        private readonly Order $order,
        public readonly ReturnStatus $status,
        private readonly ?string $note = null,
        private readonly ?string $shippingCode = null,
        public readonly ?string $reasonCode = null,
        private readonly ?string $requestedAt = null,
        public readonly array $pieces = [],
        private readonly ?ReturnDestination $destination = null,
    ) {
        $this->aboutOrder($order);
    }

    /**
     * The steps the customer is told about; internal steps (inspection, refund started, closing) send nothing.
     */
    public static function supports(ReturnStatus $status): bool
    {
        return in_array($status, [ReturnStatus::Requested, ReturnStatus::InfoRequested, ReturnStatus::Approved, ReturnStatus::AwaitingShipment, ReturnStatus::Received, ReturnStatus::Rejected, ReturnStatus::Exchanged, ReturnStatus::CancelledByCustomer], true);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('returns.mail.'.$this->status->value.'.subject', ['number' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.return-status',
            text: 'mail.return-status-text',
            with: [
                'brand' => app(GeneralSettings::class)->brand_name,
                'locale' => $this->order->locale,
                'number' => $this->order->order_number,
                'step' => $this->status->value,
                'note' => in_array($this->status, [ReturnStatus::InfoRequested, ReturnStatus::Rejected], true) ? $this->note : null,
                'code' => $this->status === ReturnStatus::AwaitingShipment ? $this->shippingCode : null,
                'address' => $this->sendsParcel() ? $this->destination?->address() : null,
                'carrier' => $this->sendsParcel() ? $this->destination?->carrier() : null,
                'link' => app(OrderLinks::class)->signed($this->order),
                'pieces' => $this->status === ReturnStatus::Requested ? $this->pieces : [],
                'notice' => $this->status === ReturnStatus::Requested ? $this->notice() : null,
            ],
        );
    }

    private function sendsParcel(): bool
    {
        return in_array($this->status, [ReturnStatus::Approved, ReturnStatus::AwaitingShipment], true);
    }

    private function notice(): ?string
    {
        if ($this->reasonCode === null || $this->requestedAt === null) {
            return null;
        }

        $locale = $this->order->locale;

        return (string) __('returns.mail.notice', [
            'date' => CarbonImmutable::parse($this->requestedAt, 'UTC')->setTimezone(app(GeneralSettings::class)->timezone)->settings(['locale' => $locale])->isoFormat('LLL'),
            'reason' => (string) __('customer.returns.reasons.'.$this->reasonCode, [], $locale),
        ], $locale);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}
