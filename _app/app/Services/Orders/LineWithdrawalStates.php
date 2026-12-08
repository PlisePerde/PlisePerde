<?php

declare(strict_types=1);

namespace App\Services\Orders;

use Illuminate\Support\Facades\DB;

/**
 * Line by line whether the right of withdrawal applies, for the order confirmation page and e-mail (MSF-11, MSF-13, IAD-05).
 * Service lines follow the service rules of the contract and are not listed.
 */
final class LineWithdrawalStates
{
    /**
     * @return list<array{text: string, exempt: bool}>
     */
    public function of(int $orderId, string $locale): array
    {
        return array_values(DB::table('order_items')->where('order_id', $orderId)->where('item_kind', '!=', 'service')->orderBy('line_no')->get(['line_no', 'product_title_snapshot', 'is_withdrawal_exempt'])
            ->map(static fn (object $item): array => [
                'text' => $item->line_no.'. '.$item->product_title_snapshot.' · '.__('legal_copy.line.'.($item->is_withdrawal_exempt ? 'exempt' : 'withdrawable'), [], $locale),
                'exempt' => (bool) $item->is_withdrawal_exempt,
            ])->all());
    }
}
