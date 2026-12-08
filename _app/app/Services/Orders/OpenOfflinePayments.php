<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\BankTransferStatus;
use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Closes the offline payments (bank transfer, cash on delivery) that still wait for money when their order is cancelled, so no
 * screen keeps asking for a payment of a closed order. Card attempts are left alone: their result may still arrive and is then
 * compensated (ODM-25).
 */
final class OpenOfflinePayments
{
    public function close(int $orderId, CarbonInterface $at): void
    {
        DB::table('bank_transfer_payments')->where('order_id', $orderId)
            ->whereIn('status', [BankTransferStatus::AwaitingTransfer->value, BankTransferStatus::TransferReceived->value, BankTransferStatus::Rejected->value])
            ->update(['status' => BankTransferStatus::Expired->value, 'decided_by_user_id' => null, 'decided_at' => null, 'updated_at' => $at]);

        DB::table('payment_attempts')->where('order_id', $orderId)
            ->whereIn('provider', [PaymentMethod::BankTransfer->value, PaymentMethod::CashOnDelivery->value])
            ->where('status', 'pending')
            ->update(['status' => 'cancelled', 'updated_at' => $at]);
    }
}
