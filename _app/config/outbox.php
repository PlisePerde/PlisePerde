<?php

declare(strict_types=1);
use App\Services\Documents\OrderConfirmationHandler;
use App\Services\Invoicing\InvoiceCreditRequestedHandler;
use App\Services\Invoicing\InvoiceIssuedHandler;
use App\Services\Invoicing\InvoiceRequestedHandler;
use App\Services\Legal\LegalVersionPublishedHandler;
use App\Services\Notifications\DeliveryDateChangedHandler;
use App\Services\Notifications\OrderStatusNotificationHandler;
use App\Services\Notifications\OrderUpdateNotificationHandler;
use App\Services\Notifications\PaymentNoticeHandler;
use App\Services\Purchasing\PurchaseOrderSentHandler;
use App\Services\Returns\ReturnStatusNotificationHandler;
use App\Services\Services\DeliveryReceiptHandler;
use App\Services\Services\InstallationCompletedHandler;

return [
    /*
    | Claim lease in seconds; at least twice the one-minute relay cron interval (SSY-03).
    */
    'lease_seconds' => (int) env('OUTBOX_LEASE_SECONDS', 180),

    /*
    | Messages one `outbox:relay` run claims (the schedule repeats every minute, so a backlog drains over several runs), and the
    | memory floor the run raises the PHP limit to: PDF-producing handlers do not fit the 128M command line default.
    */
    'batch_size' => (int) env('OUTBOX_BATCH_SIZE', 25),
    'memory_limit' => env('OUTBOX_MEMORY_LIMIT', '512M'),

    /*
    | Days a published message is kept before `outbox:prune` deletes it (data-retention.md).
    */
    'retention_days' => 30,

    /*
    | topic => handler class (App\Contracts\OutboxHandler). A message whose topic has no handler is not claimed: it stays
    | pending with its attempts intact (visible to the oldest-pending-age monitor) until a handler is registered.
    */
    'handlers' => [
        'order.status_changed' => OrderStatusNotificationHandler::class,
        'shipment.status_changed' => OrderUpdateNotificationHandler::class,
        'purchase_order.sent' => PurchaseOrderSentHandler::class,
        'delivery.receipt' => DeliveryReceiptHandler::class,
        'installation.completed' => InstallationCompletedHandler::class,
        'invoice.requested' => InvoiceRequestedHandler::class,
        'invoice.credit_requested' => InvoiceCreditRequestedHandler::class,
        'invoice.issued' => InvoiceIssuedHandler::class,
        'legal.version_published' => LegalVersionPublishedHandler::class,
        'payment.notice' => PaymentNoticeHandler::class,
        'order.delivery_date_changed' => DeliveryDateChangedHandler::class,
        'order.created' => OrderConfirmationHandler::class,
        'return.status_changed' => ReturnStatusNotificationHandler::class,
    ],
];
