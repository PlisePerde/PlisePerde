<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\BankTransferStatus;
use App\Enums\CaptureMismatch;
use App\Enums\OrderStatus;
use App\Enums\RefundReason;
use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\InventoryLedger;
use App\Services\Localization\ShopClock;
use App\Services\Notifications\PaymentNotices;
use App\Services\Orders\OrderStatusTransitionService;
use App\Services\Orders\OrderStockHold;
use App\Settings\PaymentSettings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

/**
 * Bank transfer / EFT: the customer pays outside the site, an operator approves, and an unpaid order expires after
 * the configured hours (SPY-08, SPY-09). Approval is a recorded manual capture; the last decision wins only once.
 */
final readonly class BankTransferPayments
{
    private const string PROVIDER = 'bank_transfer';

    private const string SCOPE = 'bank_transfer:manual';

    /** Statuses a decision can still be made on. */
    private const array OPEN = ['awaiting_transfer', 'transfer_received'];

    /** Statuses the deadline closes: nothing was reported, or the report was rejected and nothing new followed (ODM-33). */
    private const array UNANSWERED = ['awaiting_transfer', 'rejected'];

    public function __construct(
        private PaymentSettings $settings,
        private OrderStockHold $stock,
        private InventoryLedger $ledger,
        private OrderStatusTransitionService $transitions,
        private PaymentNotices $notices,
        private AuditLogger $audit,
        private CancellationRefunds $refunds,
        private ShopClock $clock,
    ) {}

    /**
     * Opens the payment for a pending order using the first configured account in the order currency.
     */
    public function start(Order $order): int
    {
        return DB::transaction(function () use ($order): int {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== OrderStatus::PendingPayment || $locked->payment_due_at === null) {
                throw PaymentNotAllowedException::orderNotPayable();
            }

            $account = $this->accountFor($locked->currency_code);
            $now = now();
            $number = (int) DB::table('payment_attempts')->where('order_id', $locked->id)->max('attempt_no') + 1;

            $attemptId = DB::table('payment_attempts')->insertGetId([
                'order_id' => $locked->id,
                'attempt_no' => $number,
                'provider' => self::PROVIDER,
                'provider_scope' => self::SCOPE,
                'provider_conversation_key' => 'order-'.$locked->id.'-bank-'.$number,
                'status' => 'pending',
                'amount_minor' => $locked->total_minor,
                'currency_code' => $locked->currency_code,
                'expires_at' => $locked->payment_due_at,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $paymentId = DB::table('bank_transfer_payments')->insertGetId([
                'public_id' => Str::upper((string) Str::ulid()),
                'payment_attempt_id' => $attemptId,
                'order_id' => $locked->id,
                'bank_name_snapshot' => $account['bank_name'],
                'account_holder_snapshot' => $account['account_holder'],
                'iban_snapshot' => $account['iban'],
                'currency_code' => $locked->currency_code,
                'amount_minor' => $locked->total_minor,
                'expires_at' => $locked->payment_due_at,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->notices->publish(PaymentNotices::TRANSFER_INSTRUCTIONS, $locked);

            return $paymentId;
        });
    }

    /**
     * Opens the transfer payment of a fresh order; a repeated submit of the same order finds its attempt and does nothing.
     */
    public function startOnce(Order $order): void
    {
        if (! DB::table('payment_attempts')->where('order_id', $order->id)->exists()) {
            $this->start($order);
        }
    }

    /**
     * The customer says the transfer was made; only an operator decision changes the order.
     */
    public function markReceived(int $paymentId): bool
    {
        return DB::transaction(function () use ($paymentId): bool {
            $locked = $this->lockOrderThenPayment($paymentId);
            $payment = $locked['payment'] ?? null;

            if ($payment === null || ! in_array($payment->status, ['awaiting_transfer', 'rejected'], true)) {
                return false;
            }

            $order = $locked['order'] ?? throw (new ModelNotFoundException)->setModel(Order::class);

            // A rejected transfer may be answered with a new receipt (ODM-30 state diagram) while the order still waits for its payment.
            if ($order->status !== OrderStatus::PendingPayment) {
                return false;
            }

            return $this->move($paymentId, [(string) $payment->status], [
                'status' => 'transfer_received', 'transfer_received_at' => now(), 'decided_by_user_id' => null, 'decided_at' => null, 'decision_note' => null, 'version' => (int) $payment->version + 1,
            ]) === 1;
        });
    }

    /**
     * Approves the transfer: records the manual capture of the money that arrived, places the order and keeps the stock reserved.
     * A short amount can never be approved (ODM-32, see rejectShort()); a surplus is captured too and promised back as a manual
     * refund. Returns false when expiry or another decision won the race.
     *
     * @param  int|null  $receivedMinor  the amount of the bank movement; null means the expected amount
     * @param  string|null  $receivedOn  the date of the bank movement (Y-m-d); null means today
     * @param  bool  $addEarlier  the operator says the short movements on record came on top of this one (never assumed)
     *
     * @throws PaymentNotAllowedException the amount is short, or the order no longer waits for its payment
     */
    public function approve(int $paymentId, ?int $actorId, ?string $note = null, ?int $receivedMinor = null, ?string $receivedOn = null, bool $addEarlier = false): bool
    {
        return DB::transaction(function () use ($paymentId, $actorId, $note, $receivedMinor, $receivedOn, $addEarlier): bool {
            $locked = $this->lockOrderThenPayment($paymentId);
            $payment = $locked['payment'] ?? null;

            if ($payment === null) {
                return false;
            }

            $order = $locked['order'] ?? throw (new ModelNotFoundException)->setModel(Order::class);
            $received = ($receivedMinor ?? (int) $payment->amount_minor) + ($addEarlier ? $this->shortTotal($paymentId) : 0);

            if ($received < (int) $payment->amount_minor && ! $this->acceptsAsDeposit((int) $payment->amount_minor, $received)) {
                throw PaymentNotAllowedException::transferShort();
            }

            // The sweep may have given the stock back after the window closed; an approval then cannot place the order without it (ODM-20).
            throw_if($order->status === OrderStatus::PendingPayment && $this->stock->wasReleased($order->id), PaymentNotAllowedException::orderNotPayable());

            $now = now();
            $moved = DB::table('bank_transfer_payments')->where('id', $paymentId)->whereIn('status', self::OPEN)->update([
                'status' => BankTransferStatus::Approved->value, 'decided_by_user_id' => $actorId, 'decided_at' => $now, 'decision_note' => $note,
                'received_minor' => $received, 'received_on' => $receivedOn ?? $this->clock->today(), 'version' => (int) $payment->version + 1, 'updated_at' => $now,
            ]);

            if ($moved !== 1 || $order->status !== OrderStatus::PendingPayment) {
                throw_if($moved === 1, PaymentNotAllowedException::orderNotPayable());

                return false;
            }

            $operationId = DB::table('payment_operations')->insertGetId([
                'payment_attempt_id' => $payment->payment_attempt_id,
                'kind' => 'capture',
                'operation_key' => 'capture:bank:'.$paymentId,
                'amount_minor' => $received,
                'status' => 'succeeded',
                'attempt_count' => 1,
                'created_at' => $now,
                'resolved_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('payment_provider_effects')->insert([
                'payment_operation_id' => $operationId,
                'provider' => self::PROVIDER,
                'provider_scope' => self::SCOPE,
                'effect_kind' => 'manual_capture',
                'provider_effect_key' => 'bank_transfer:'.$paymentId.':approval',
                'amount_minor' => $received,
                'observed_via' => 'admin',
                'observed_at' => $now,
            ]);
            DB::table('payment_attempts')->where('id', $payment->payment_attempt_id)->where('status', '<>', 'succeeded')->update(['status' => 'succeeded', 'updated_at' => $now]);
            $this->transitions->transition($order, OrderStatus::Placed, 'transfer_approved', 'admin', $actorId, filled($note) ? $note : 'bank transfer approved');

            if ($received > (int) $payment->amount_minor) {
                $this->refunds->open($order, $received - (int) $payment->amount_minor, RefundReason::Overpayment, $actorId);
            }

            $this->auditDecision('transfer_approved', $order, $actorId, ['received_minor' => $received, 'expected_minor' => (int) $payment->amount_minor, 'received_on' => $receivedOn ?? $this->clock->today(), 'deposit' => $received < (int) $payment->amount_minor]);
            $this->notices->publish(PaymentNotices::PAYMENT_CONFIRMED, $order);

            return true;
        });
    }

    /**
     * Whether a short transfer is taken as a deposit (TD-008): the shop set a deposit share and the money reaches it. Below the share a
     * short amount is still never approved (ODM-32).
     */
    public function acceptsAsDeposit(int $expectedMinor, int $receivedMinor): bool
    {
        $percent = $this->settings->bank_transfer_deposit_percent;

        return $percent !== null && $percent >= 1 && $percent <= 99 && $receivedMinor < $expectedMinor && $receivedMinor * 100 >= $expectedMinor * $percent;
    }

    /**
     * Records an extra bank-transfer collection on an order that was already paid (a measurement price rise, HZM-13a) as its own
     * capture, so the refund ceiling covers everything the customer actually paid (ODM-43a). Repeating the same reference is a no-op.
     * Must run inside the caller's transaction.
     *
     * @param  string  $reference  stable key of the collection (e.g. `balance:<ulid>` from BankTransferBalance)
     * @return bool false when the order has no earlier capture to hang it on
     */
    public function recordSupplementalCapture(Order $order, int $amountMinor, string $reference, ?int $actorId): bool
    {
        $attemptId = DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->where('a.order_id', $order->id)->where('o.kind', 'capture')->where('o.status', 'succeeded')->orderBy('o.id')->value('o.payment_attempt_id');

        if ($attemptId === null || $amountMinor <= 0) {
            return false;
        }

        $key = 'capture:supplement:'.$reference;

        if (DB::table('payment_operations')->where('operation_key', $key)->exists()) {
            return true;
        }

        $now = now();
        $operationId = DB::table('payment_operations')->insertGetId([
            'payment_attempt_id' => $attemptId, 'kind' => 'capture', 'operation_key' => $key, 'amount_minor' => $amountMinor, 'status' => 'succeeded',
            'attempt_count' => 1, 'created_at' => $now, 'resolved_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('payment_provider_effects')->insert([
            'payment_operation_id' => $operationId, 'provider' => self::PROVIDER, 'provider_scope' => self::SCOPE, 'effect_kind' => 'manual_capture',
            'provider_effect_key' => 'bank_transfer:supplement:'.$reference, 'amount_minor' => $amountMinor, 'observed_via' => 'admin', 'observed_at' => $now,
        ]);

        return true;
    }

    /**
     * Money that reached the account after the order was closed (OTM-55, ODM-25): the amount of the bank movement is
     * captured, whatever the order expected, the order stays as it is, and the people who refund are told to send that amount
     * back by hand. Once per transfer.
     *
     * @return bool false when no money is named, the order still waits (approve it instead) or the money is already recorded
     */
    public function recordLateTransfer(int $paymentId, int $actorId, string $note, int $receivedMinor, string $receivedOn): bool
    {
        if ($receivedMinor <= 0) {
            return false;
        }

        $recorded = DB::transaction(function () use ($paymentId, $actorId, $note, $receivedMinor, $receivedOn): ?array {
            $locked = $this->lockOrderThenPayment($paymentId);
            $payment = $locked['payment'] ?? null;

            if ($payment === null || ! in_array($payment->status, ['expired', 'rejected', 'awaiting_transfer'], true)) {
                return null;
            }

            $order = $locked['order'] ?? throw (new ModelNotFoundException)->setModel(Order::class);
            $key = 'capture:bank:'.$paymentId;

            if ($order->status !== OrderStatus::Cancelled || DB::table('payment_operations')->where('operation_key', $key)->exists()) {
                return null;
            }

            $now = now();
            $operationId = DB::table('payment_operations')->insertGetId([
                'payment_attempt_id' => $payment->payment_attempt_id, 'kind' => 'capture', 'operation_key' => $key, 'amount_minor' => $receivedMinor,
                'status' => 'succeeded', 'attempt_count' => 1, 'created_at' => $now, 'resolved_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('payment_provider_effects')->insert([
                'payment_operation_id' => $operationId, 'provider' => self::PROVIDER, 'provider_scope' => self::SCOPE, 'effect_kind' => 'manual_capture',
                'provider_effect_key' => 'bank_transfer:'.$paymentId.':late', 'amount_minor' => $receivedMinor, 'observed_via' => 'admin', 'observed_at' => $now,
            ]);
            // The row keeps its decision; only the movement that really arrived is written beside it.
            DB::table('bank_transfer_payments')->where('id', $paymentId)->update(['received_minor' => $receivedMinor, 'received_on' => $receivedOn, 'updated_at' => $now]);
            DB::table('payment_attempts')->where('id', $payment->payment_attempt_id)->update(['status' => 'succeeded', 'updated_at' => $now]);
            $this->audit->record('payment', 'late_transfer_recorded', 'Bank transfer received after the order was closed', ['order' => $order->public_id, 'note' => $note, 'received_minor' => $receivedMinor, 'expected_minor' => (int) $payment->amount_minor, 'received_on' => $receivedOn], $order, User::query()->find($actorId));

            return [$order, $operationId];
        });

        if ($recorded === null) {
            return false;
        }

        DB::afterCommit(static fn () => app(CaptureCompensation::class)->open($recorded[0], $recorded[1], CaptureMismatch::OrderClosed, null));

        return true;
    }

    /**
     * Rejects the reported transfer and tells the customer; the order keeps waiting until its deadline, so a new receipt may follow.
     *
     * @param  int|null  $shortByMinor  the missing difference when the amount was short (ODM-32)
     */
    public function reject(int $paymentId, ?int $actorId, ?string $note = null, ?int $shortByMinor = null, ?int $receivedMinor = null, ?string $receivedOn = null): bool
    {
        return DB::transaction(function () use ($paymentId, $actorId, $note, $shortByMinor, $receivedMinor, $receivedOn): bool {
            $payment = DB::table('bank_transfer_payments')->where('id', $paymentId)->lockForUpdate()->first();

            if ($payment === null) {
                return false;
            }

            $moved = $this->move($paymentId, self::OPEN, ['status' => BankTransferStatus::Rejected->value, 'decided_by_user_id' => $actorId, 'decided_at' => now(), 'decision_note' => $note, 'received_minor' => $receivedMinor, 'received_on' => $receivedOn, 'version' => (int) $payment->version + 1]);

            if ($moved !== 1) {
                return false;
            }

            $order = Order::query()->findOrFail((int) $payment->order_id);
            $this->auditDecision('transfer_rejected', $order, $actorId, array_filter(['short_by_minor' => $shortByMinor, 'received_minor' => $receivedMinor, 'received_on' => $receivedOn], static fn (mixed $value): bool => $value !== null));
            $this->notices->publish(PaymentNotices::TRANSFER_REJECTED, $order, $shortByMinor === null ? [] : ['short_by_minor' => $shortByMinor]);

            return true;
        });
    }

    /**
     * ODM-32: money short of the order total is never approved; the transfer is rejected as "short amount" and the customer is told
     * the difference.
     */
    public function rejectShort(int $paymentId, ?int $actorId, int $receivedMinor, string $receivedOn, string $note): bool
    {
        $expected = (int) DB::table('bank_transfer_payments')->where('id', $paymentId)->value('amount_minor');

        if ($receivedMinor >= $expected) {
            return false;
        }

        return DB::transaction(function () use ($paymentId, $actorId, $receivedMinor, $receivedOn, $note, $expected): bool {
            if (! $this->reject($paymentId, $actorId, trim(__('payments_admin.bank.short_note').' '.$note), $expected - $receivedMinor, $receivedMinor, $receivedOn)) {
                return false;
            }

            DB::table('bank_transfer_short_movements')->insert(['bank_transfer_payment_id' => $paymentId, 'amount_minor' => $receivedMinor, 'received_on' => $receivedOn, 'note' => $note, 'recorded_by_user_id' => $actorId, 'created_at' => now()]);
            // The row shows everything that arrived so far, which is what has to go back if the order ends unpaid.
            DB::table('bank_transfer_payments')->where('id', $paymentId)->update(['received_minor' => $this->shortTotal($paymentId)]);

            return true;
        });
    }

    /**
     * What arrived in short movements of this transfer so far.
     */
    public function shortTotal(int $paymentId): int
    {
        return (int) DB::table('bank_transfer_short_movements')->where('bank_transfer_payment_id', $paymentId)->sum('amount_minor');
    }

    /**
     * @param  array<string, bool|int|string>  $details
     */
    private function auditDecision(string $event, Order $order, ?int $actorId, array $details): void
    {
        $this->audit->record('payment', $event, 'Bank transfer decision recorded', ['order' => $order->public_id] + $details, $order, $actorId === null ? null : User::query()->find($actorId));
    }

    /**
     * Moves the deadline of an open transfer forward, once (STK-24, Q-58): the payment, its attempt, the order and the open stock
     * reservations all follow, so nothing expires before the new time.
     *
     * @return bool false when the transfer is no longer open or was already extended
     */
    public function extend(int $paymentId, int $actorId, int $hours, string $note): bool
    {
        if ($hours < 1 || $hours > $this->settings->bank_transfer_max_extension_hours) {
            throw PaymentNotAllowedException::extensionOutOfRange($this->settings->bank_transfer_max_extension_hours);
        }

        return DB::transaction(function () use ($paymentId, $actorId, $hours, $note): bool {
            $locked = $this->lockOrderThenPayment($paymentId);
            $payment = $locked['payment'] ?? null;

            if ($payment === null || ! in_array($payment->status, ['awaiting_transfer', 'transfer_received'], true) || $payment->extended_at !== null) {
                return false;
            }

            $order = $locked['order'] ?? throw (new ModelNotFoundException)->setModel(Order::class);
            $until = Carbon::parse((string) $payment->expires_at)->addHours($hours);
            $now = now();

            DB::table('bank_transfer_payments')->where('id', $paymentId)->update(['expires_at' => $until, 'extended_at' => $now, 'version' => (int) $payment->version + 1, 'updated_at' => $now]);
            DB::table('payment_attempts')->where('id', $payment->payment_attempt_id)->update(['expires_at' => $until, 'updated_at' => $now]);
            DB::table('orders')->where('id', $order->id)->update(['payment_due_at' => $until, 'updated_at' => $now]);
            $this->ledger->extendOrderHolds($order->id, $until);
            $this->audit->record('payment', 'transfer_extended', 'Bank transfer deadline extended', ['order' => $order->public_id, 'hours' => $hours, 'reason' => $note], $order, User::query()->find($actorId));

            return true;
        });
    }

    /**
     * Cancels unpaid transfer orders past their deadline (not those under review, ODM-34) and returns their stock. Run every minute.
     */
    public function expireDue(): int
    {
        $expired = 0;

        DB::table('bank_transfer_payments')->where('expires_at', '<', now())
            ->where(fn ($query) => $query->whereIn('status', self::UNANSWERED)->orWhereIn('id', TransferUnderReview::lapsedDeclarationIds()))
            ->orderBy('id')->pluck('id')->each(function (int|string $id) use (&$expired): void {
                try {
                    if ($this->expire((int) $id)) {
                        $expired++;
                    }
                } catch (Throwable $exception) {
                    // One broken payment never stops the rest of the round (RD-S3-003).
                    report($exception);
                }
            });

        return $expired;
    }

    private function expire(int $paymentId): bool
    {
        return DB::transaction(function () use ($paymentId): bool {
            $locked = $this->lockOrderThenPayment($paymentId);
            $payment = $locked['payment'] ?? null;

            // A transfer with a receipt waits for a person and is never expired by the clock; a bare declaration only for the grace period (ODM-34).
            if ($payment === null || (! in_array($payment->status, self::UNANSWERED, true) && ! $this->isLapsedDeclaration($paymentId))) {
                return false;
            }

            $order = $locked['order'] ?? throw (new ModelNotFoundException)->setModel(Order::class);
            $now = now();
            // `rejected → expired` clears the decision fields (the decision CHECK); the note stays as the history of the rejection.
            DB::table('bank_transfer_payments')->where('id', $paymentId)->update(['status' => 'expired', 'decided_by_user_id' => null, 'decided_at' => null, 'version' => (int) $payment->version + 1, 'updated_at' => $now]);
            DB::table('payment_attempts')->where('id', $payment->payment_attempt_id)->whereNotIn('status', ['succeeded', 'cancelled'])->update(['status' => 'expired', 'updated_at' => $now]);

            if ($order->status === OrderStatus::PendingPayment) {
                $this->transitions->transition($order, OrderStatus::Cancelled, 'payment_expired', 'system');
            }

            // An order that was already closed (or one the transition cancelled above) holds nothing; releasing again moves nothing.
            $this->stock->release($order->id);

            return true;
        });
    }

    /**
     * Locks the order first and the payment second, the one order every write path keeps (SPC-02-0059); the payment row is only read
     * unlocked to learn which order it belongs to.
     *
     * @return array{payment: stdClass, order: Order}|null
     */
    private function lockOrderThenPayment(int $paymentId): ?array
    {
        $orderId = DB::table('bank_transfer_payments')->where('id', $paymentId)->value('order_id');

        if ($orderId === null) {
            return null;
        }

        $order = Order::query()->lockForUpdate()->findOrFail((int) $orderId);
        $payment = DB::table('bank_transfer_payments')->where('id', $paymentId)->lockForUpdate()->first();

        return $payment === null ? null : ['payment' => $payment, 'order' => $order];
    }

    private function isLapsedDeclaration(int $paymentId): bool
    {
        return TransferUnderReview::lapsedDeclarationIds()->where('bank_transfer_payments.id', $paymentId)->exists();
    }

    /**
     * @param  list<string>  $from
     * @param  array<string, mixed>  $values
     */
    private function move(int $paymentId, array $from, array $values): int
    {
        return DB::table('bank_transfer_payments')->where('id', $paymentId)->whereIn('status', $from)->update($values + ['updated_at' => now()]);
    }

    /**
     * The one rule for "this currency has a usable account": checkout offers the method exactly when `start()` can complete it.
     */
    public function hasAccountIn(string $currency): bool
    {
        return $this->account($currency) !== null;
    }

    /**
     * @return array{bank_name: string, account_holder: string, iban: string}
     */
    public function accountFor(string $currency): array
    {
        return $this->account($currency) ?? throw PaymentNotAllowedException::noBankAccount($currency);
    }

    /**
     * @return array{bank_name: string, account_holder: string, iban: string}|null
     */
    private function account(string $currency): ?array
    {
        foreach ($this->settings->bank_transfer_accounts as $account) {
            if (($account['currency_code'] ?? null) === $currency && isset($account['bank_name'], $account['account_holder'], $account['iban'])) {
                return ['bank_name' => (string) $account['bank_name'], 'account_holder' => (string) $account['account_holder'], 'iban' => (string) $account['iban']];
            }
        }

        return null;
    }
}
