<?php

declare(strict_types=1);

namespace App\Services\Payments;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The same receipt file shown for more than one order (H-05). It only warns: one transfer can honestly pay two orders, so
 * the operator checks the bank movement and decides.
 */
final readonly class ReusedReceipts
{
    /**
     * @return list<string> the numbers of the other orders that carry a file of this transfer
     */
    public function otherOrders(int $paymentId, int $orderId): array
    {
        return array_values(DB::table('bank_transfer_receipts as mine')
            ->join('bank_transfer_receipts as theirs', 'theirs.content_sha256', '=', 'mine.content_sha256')
            ->join('bank_transfer_payments as p', 'p.id', '=', 'theirs.bank_transfer_payment_id')
            ->join('orders as o', 'o.id', '=', 'p.order_id')
            ->where('mine.bank_transfer_payment_id', $paymentId)
            ->where('p.order_id', '<>', $orderId)
            ->distinct()->orderBy('o.order_number')->pluck('o.order_number')->map(strval(...))->all());
    }

    /**
     * Narrows a `bank_transfer_receipts` sub-query to files that another order carries too.
     */
    public static function whereSameFileOnAnotherOrder(Builder $same): void
    {
        $same->selectRaw('1')->from('bank_transfer_receipts as theirs')
            ->join('bank_transfer_payments as other', 'other.id', '=', 'theirs.bank_transfer_payment_id')
            ->join('bank_transfer_payments as own', 'own.id', '=', 'bank_transfer_receipts.bank_transfer_payment_id')
            ->whereColumn('theirs.content_sha256', 'bank_transfer_receipts.content_sha256')
            ->whereColumn('other.order_id', '<>', 'own.order_id');
    }
}
