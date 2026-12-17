<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\Order;
use App\Services\Messaging\AfterResponse;
use App\Services\Outbox\Outbox;
use App\Services\Outbox\OutboxRelay;
use Illuminate\Support\Facades\DB;

/**
 * Customer messages about a payment go through the outbox (ODM-50): the message is written in the transaction of the payment
 * change, delivered right after that commit and, when delivery fails or the process dies, again by `outbox:relay`. The handler
 * applies one event once.
 */
final readonly class PaymentNotices
{
    public const string TOPIC = 'payment.notice';

    public const string TRANSFER_INSTRUCTIONS = 'transfer_instructions';

    public const string COD_RECEIVED = 'cod_received';

    public const string PAYMENT_CONFIRMED = 'payment_confirmed';

    public const string TRANSFER_REJECTED = 'transfer_rejected';

    public const string PAYMENT_FAILED = 'payment_failed';

    public const string REFUNDED = 'refunded';

    public function __construct(private Outbox $outbox, private OutboxRelay $relay) {}

    /**
     * @param  array<string, int|string>  $extra  identifiers and amounts only, never personal data (SSY-02)
     */
    public function publish(string $kind, Order $order, array $extra = []): void
    {
        $eventId = $this->outbox->publish(self::TOPIC, 'order:'.$order->public_id, ['v' => 1, 'kind' => $kind, 'order_public_id' => $order->public_id] + $extra);

        // Delivered once the buyer has the answer (ADR-0835): a send that never happens stays in the outbox for `outbox:relay`.
        DB::afterCommit(function () use ($eventId): void {
            AfterResponse::run(function () use ($eventId): void {
                $this->relay->run([self::TOPIC => app(PaymentNoticeHandler::class)], 1, $eventId);
            });
        });
    }
}
