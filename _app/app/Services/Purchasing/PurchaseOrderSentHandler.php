<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Contracts\OutboxHandler;
use App\Mail\PurchaseOrderMail;
use App\Services\Messaging\MessageKey;
use App\Services\Outbox\HandledEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mails a sent purchase order to the supplier (SAT-11). The address is read when the mail goes out; a redelivered event
 * sends nothing twice.
 */
final readonly class PurchaseOrderSentHandler implements OutboxHandler
{
    public function __construct(private PurchaseOrderDocument $document, private HandledEvents $handled) {}

    public function handle(string $eventId, array $payload): void
    {
        $publicId = (string) ($payload['purchase_order_public_id'] ?? '');
        $order = DB::table('purchase_orders as o')->join('suppliers as s', 's.id', '=', 'o.supplier_id')->where('o.public_id', $publicId)->first(['o.po_number', 's.email']);

        if ($order === null || ! is_string($order->email) || $order->email === '') {
            return;
        }

        $marker = 'notified:'.$eventId;

        if (! $this->handled->claim($marker)) {
            return;
        }

        try {
            Mail::to($order->email)->send(MessageKey::tag(new PurchaseOrderMail((string) $order->po_number, $this->document->pdf($publicId)), MessageKey::of('purchase_order', 'purchase_order', $publicId, $eventId, 'mail')));
        } catch (Throwable $exception) {
            $this->handled->release($marker);

            throw $exception;
        }
    }
}
