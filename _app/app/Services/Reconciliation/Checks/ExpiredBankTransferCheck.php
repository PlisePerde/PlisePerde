<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Enums\BankTransferStatus;
use App\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * No bank transfer may wait past its deadline while its order is still open: the expiry task has stopped otherwise.
 */
final class ExpiredBankTransferCheck implements ReconciliationCheck
{
    public const string KEY = 'bank_transfer_expiry';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $rows = DB::table('bank_transfer_payments as b')
            ->join('payment_attempts as a', 'a.id', '=', 'b.payment_attempt_id')
            ->join('orders as o', 'o.id', '=', 'a.order_id')
            ->where('b.status', BankTransferStatus::AwaitingTransfer->value)
            ->where('o.status', OrderStatus::PendingPayment->value)
            ->where('b.expires_at', '<', now()->subMinutes(config()->integer('reconciliation.expiry_grace_minutes')))
            ->orderBy('b.id')->pluck('o.public_id');

        return array_values($rows->map(static fn (mixed $publicId): Difference => new Difference('order:'.$publicId, 'expired_but_open'))->all());
    }
}
