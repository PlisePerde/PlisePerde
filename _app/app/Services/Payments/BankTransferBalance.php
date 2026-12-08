<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Measurement\MeasurementRecording;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The balance of an order that is owed more than it has paid (TD-008): what is still owed, and the staff step that records a further
 * transfer against it with the person, the bank date and the note audited. It never collects more than is owed. Two things open a
 * balance: a bank transfer approved as a deposit, and a team measurement that raised the order total after the customer paid (CK-012;
 * staff note the customer's approval in the collection note, production is never held for it).
 */
final readonly class BankTransferBalance
{
    public function __construct(private BankTransferPayments $transfers, private CapturedPayments $captured, private AuditLogger $audit) {}

    /**
     * What the customer still owes; 0 unless a transfer was approved short as a deposit or a team measurement raised a paid order.
     */
    public function due(int $orderId): int
    {
        if (! $this->depositApproved($orderId) && ! $this->measurementRaisedTotal($orderId)) {
            return 0;
        }

        $captured = $this->captured->capturedForOrder($orderId);
        $total = (int) DB::table('orders')->where('id', $orderId)->value('total_minor');

        return $captured > 0 ? max(0, $total - $captured) : 0;
    }

    private function depositApproved(int $orderId): bool
    {
        return DB::table('bank_transfer_payments')->where('order_id', $orderId)->where('status', 'approved')->whereColumn('received_minor', '<', 'amount_minor')->exists();
    }

    private function measurementRaisedTotal(int $orderId): bool
    {
        return DB::table('activity_log')->where('log_name', 'measurement')->where('event', MeasurementRecording::AUDIT_EVENT)
            ->where('subject_type', (new Order)->getMorphClass())->where('subject_id', $orderId)->exists();
    }

    /**
     * @throws PaymentNotAllowedException nothing is owed, or the amount is not between 1 and the balance
     */
    public function collect(int $orderId, int $amountMinor, string $receivedOn, string $note, User $actor): void
    {
        DB::transaction(function () use ($orderId, $amountMinor, $receivedOn, $note, $actor): void {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $due = $this->due($order->id);

            if ($due === 0 || $amountMinor < 1 || $amountMinor > $due) {
                throw PaymentNotAllowedException::balanceOutOfRange();
            }

            $this->transfers->recordSupplementalCapture($order, $amountMinor, 'balance:'.Str::lower((string) Str::ulid()), $actor->id);
            $this->audit->record('payment', 'balance_collected', 'Balance of a deposit order collected by hand', ['order' => $order->public_id, 'amount_minor' => $amountMinor, 'due_before_minor' => $due, 'received_on' => $receivedOn, 'note' => $note], $order, $actor);
        });
    }
}
