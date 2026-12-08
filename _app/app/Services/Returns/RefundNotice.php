<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Models\Order;
use App\Services\Notifications\PaymentNotices;
use Illuminate\Support\Facades\DB;

/**
 * Sends the "your refund was made" e-mail when a return reaches `refunded`. The amount is what the refunds of that return add up
 * to; an order without an e-mail address, or a return without a refund record, sends nothing.
 */
final readonly class RefundNotice
{
    public function __construct(private PaymentNotices $notices) {}

    public function send(string $returnPublicId): void
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->first();

        if ($return === null) {
            return;
        }

        $amount = (int) DB::table('refunds')->where('return_id', $return->id)->sum('amount_minor');
        $email = DB::table('order_contacts')->where('order_id', $return->order_id)->value('email');
        $order = Order::query()->find($return->order_id);

        $method = (string) DB::table('refunds')->where('return_id', $return->id)->orderByDesc('id')->value('method');

        if ($amount > 0 && $order instanceof Order && is_string($email) && $email !== '') {
            $this->notices->publish(PaymentNotices::REFUNDED, $order, ['amount_minor' => $amount, 'method' => $method]);
        }
    }
}
