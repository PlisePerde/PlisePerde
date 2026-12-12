<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Contracts\OutboxHandler;
use App\Mail\DeliveryReceiptMail;
use App\Models\Appointment;
use App\Models\Order;
use App\Services\Documents\DeliveryReceipt;
use App\Services\Documents\DocumentArchive;
use App\Services\Messaging\MessageKey;
use App\Services\Orders\OrderLinks;
use App\Services\Outbox\HandledEvents;
use App\Services\Routing\CustomerPanelPaths;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the delivery receipt of a confirmed installation (HZM-42): the PDF is rendered now and mailed with the link to the
 * warranty certificate (the member's orders page, or the guest's signed order page). A failure is retried by the relay; the
 * event marker keeps a repeated delivery of the same event from mailing twice.
 */
final readonly class DeliveryReceiptHandler implements OutboxHandler
{
    public const string TOPIC = 'delivery.receipt';

    public function __construct(private DeliveryReceipt $receipt, private DocumentArchive $archive, private OrderLinks $links, private CustomerPanelPaths $panel, private HandledEvents $handled) {}

    public function handle(string $eventId, array $payload): void
    {
        $appointment = Appointment::query()->where('public_id', (string) ($payload['appointment_public_id'] ?? ''))->first();

        if (! $appointment instanceof Appointment || $appointment->contact_email === null) {
            return;
        }

        $marker = 'notified:'.$eventId;

        if (! $this->handled->claim($marker)) {
            return;
        }

        try {
            $receipt = $this->receipt->stored($appointment);
            Mail::to($appointment->contact_email)->send(MessageKey::tag(new DeliveryReceiptMail($appointment, $receipt->bytes, $receipt->fileName, $this->warrantyUrl($appointment)), MessageKey::of('delivery_receipt', 'appointment', $appointment->public_id, '1', 'mail')));
            $this->archive->markSent($receipt);
        } catch (Throwable $exception) {
            $this->handled->release($marker);

            throw $exception;
        }
    }

    private function warrantyUrl(Appointment $appointment): ?string
    {
        $order = $appointment->order_id === null ? null : Order::query()->find($appointment->order_id);

        if (! $order instanceof Order) {
            return null;
        }

        return $order->user_id === null ? $this->links->signed($order) : url($this->panel->orders($this->panel->memberLocale($order->locale)));
    }
}
