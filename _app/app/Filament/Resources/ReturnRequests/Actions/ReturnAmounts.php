<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Actions;

use App\Models\ReturnRequest;
use App\Services\Localization\MoneyFormatter;
use App\Services\Returns\ReturnRefunds;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

/**
 * The amounts of a return written in its order's currency, as the screens show them.
 */
final class ReturnAmounts
{
    /**
     * What the money step would pay back now (IAD-25); `$refundOutbound` is the choice staff are making in the open form, if any.
     */
    public static function due(ReturnRequest $record, ?bool $refundOutbound = null): string
    {
        return self::money($record->order_id, app(ReturnRefunds::class)->amountDue($record->public_id, $refundOutbound));
    }

    public static function money(int $orderId, int $minor): string
    {
        $order = DB::table('orders as o')->join('currencies as c', 'c.code', '=', 'o.currency_code')->where('o.id', $orderId)->first(['c.code', 'c.exponent']);

        return $order === null ? '—' : app(MoneyFormatter::class)->format(Money::ofMinor($minor, (string) $order->code, (int) $order->exponent), app()->getLocale());
    }
}
