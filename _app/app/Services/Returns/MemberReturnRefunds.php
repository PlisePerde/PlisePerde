<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Services\Localization\MoneyFormatter;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

/**
 * The money paid back for each of a member's returns, as the return list shows it (customer-panel.md "İadeler"): the amount and whether
 * the refund has gone through. Failed refunds are not shown; they are retried by staff.
 */
final readonly class MemberReturnRefunds
{
    public function __construct(private MoneyFormatter $formatter) {}

    /**
     * @return array<int, string> return id => text
     */
    public function forMember(int $userId): array
    {
        $rows = DB::table('refunds as f')
            ->join('returns as r', 'r.id', '=', 'f.return_id')
            ->join('payment_operations as p', 'p.id', '=', 'f.refund_operation_id')
            ->join('orders as o', 'o.id', '=', 'f.order_id')
            ->where('r.user_id', $userId)->where('p.status', '!=', 'failed')
            ->get(['f.return_id', 'f.amount_minor', 'f.currency_code', 'o.currency_exponent', 'p.status', 'f.method', 'f.manual_completed_at']);

        $texts = [];

        foreach ($rows->groupBy('return_id') as $returnId => $refunds) {
            $total = (int) $refunds->sum('amount_minor');
            // A bank transfer refund is done once staff record that they sent it, a card refund once the provider confirms it.
            $done = $refunds->every(static fn (object $refund): bool => $refund->method === 'manual_bank_transfer' ? $refund->manual_completed_at !== null : $refund->status === 'succeeded');
            $first = $refunds->firstOrFail();
            $amount = $this->formatter->format(Money::ofMinor($total, (string) $first->currency_code, (int) $first->currency_exponent), app()->getLocale());
            $texts[(int) $returnId] = (string) __('customer_identity.returns.'.($done ? 'refund_done' : 'refund_pending'), ['amount' => $amount]);
        }

        return $texts;
    }
}
